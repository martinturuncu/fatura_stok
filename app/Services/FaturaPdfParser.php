<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

/**
 * e-Arşiv / e-Fatura PDF'lerinden fatura alanlarını çıkarır.
 *
 * Fatura satırları kalem kalem okunur: her "N AYAR ..." satırı bir altın
 * kalemidir (ayar + gram + tutar), "İŞÇİLİK" satırı işçilik tutarıdır.
 * Böylece tek faturada birden çok ayar (örn. 8 + 14) desteklenir.
 *
 * Dönen dizi: ['data' => [..., 'kalemler' => [...]], 'warnings' => ['...']]
 */
class FaturaPdfParser
{
    public function parseFile(string $path, string $direction = 'satis'): array
    {
        $text = (new Parser())->parseFile($path)->getText();

        return $this->parseText($text, $direction);
    }

    public function parseText(string $text, string $direction = 'satis'): array
    {
        $text = $this->normalize($text);
        $warnings = [];

        $data = [
            'direction' => $direction,
            'fatura_cinsi' => null,
            'fatura_tipi' => null,
            'tarih' => null,
            'fatura_no' => null,
            'ayar' => null,
            'gram' => null,
            'milyem' => null,
            'altin_tutar' => null,
            'iscilik_tutar' => null,
            'kdv_tutar' => null,
            'total' => null,
            'satis_yeri' => null,
            'firma' => null,
            'alici' => null,
            'stok_haric' => false,
            'kalemler' => [],
        ];

        // ---- Belge cinsi ----
        if (preg_match('/e-?\s*Arşiv/iu', $text)) {
            $data['fatura_cinsi'] = 'E-ARŞİV';
        } elseif (preg_match('/e-?\s*FATURA/iu', $text)) {
            $data['fatura_cinsi'] = 'E-FATURA';
        } else {
            $warnings[] = 'Belge cinsi (e-Arşiv / e-Fatura) tespit edilemedi.';
        }

        // ---- Fatura no ----
        if (preg_match('/Fatura\s*No\s*:?\s*([A-Z0-9]{6,20})/u', $text, $m)) {
            $data['fatura_no'] = $m[1];
        } else {
            $warnings[] = 'Fatura numarası bulunamadı.';
        }

        // ---- Fatura tipi ----
        if (preg_match('/Fatura\s*Tipi\s*:?\s*([A-ZÇĞİÖŞÜ]+)/u', $text, $m)) {
            $data['fatura_tipi'] = match ($m[1]) {
                'OZELMATRAH' => 'ÖZEL MATRAH',
                'ISTISNA', 'İSTİSNA' => 'İSTİSNA',
                'SATIS', 'SATIŞ', 'TEMELFATURA', 'TICARIFATURA' => 'NORMAL',
                default => $m[1],
            };
        } else {
            $warnings[] = 'Fatura tipi bulunamadı.';
        }

        // ---- Tarih ----
        if (preg_match('/Düzenleme\s*Tarihi\s*:?\s*(\d{2})[-.\/](\d{2})[-.\/](\d{4})/su', $text, $m)
            || preg_match('/(\d{2})[-.\/](\d{2})[-.\/](\d{4})/', $text, $m)) {
            $data['tarih'] = sprintf('%s-%s-%s', $m[3], $m[2], $m[1]);
        } else {
            $warnings[] = 'Düzenleme tarihi bulunamadı.';
        }

        // ---- Kalemler (altın satırları + işçilik) ----
        [$kalemler, $iscilik, $iscilikGram, $kalemUyarilari] = $this->kalemleriAyikla($text);
        $warnings = array_merge($warnings, $kalemUyarilari);

        // Fason işçilik faturası: altın kalemi yok, gram İŞÇİLİK kaleminde
        // ("İŞÇİLİK 303,53g x 350TL"), ayar ise alttaki notta yazar
        // ("303,53 GRAM 14 AYAR ALTIN İŞLENİP...").
        if (! $kalemler && $iscilikGram !== null) {
            $ayar = null;
            if (preg_match_all('/([\d.,]+)\s*GRAM\s+(\d{1,2})\s*AYAR/iu', $text, $m, PREG_SET_ORDER)) {
                foreach ($m as $eslesme) {
                    if (abs($this->toFloat($eslesme[1]) - $iscilikGram) < 0.01) {
                        $ayar = (int) $eslesme[2];
                        break;
                    }
                }
                $ayar ??= (int) $m[0][2];
            } elseif (preg_match('/(\d{1,2})\s*AYAR/iu', $text, $m)) {
                $ayar = (int) $m[1];
            }

            $kalemler[] = ['ayar' => $ayar, 'gram' => $iscilikGram, 'altin_tutar' => 0.0];
            $data['stok_haric'] = true;
            $warnings[] = 'İşçilik faturası: gram bilgi amaçlı okundu, stok hesaplarına katılmayacak (önizlemede değiştirebilirsiniz).';
        }

        foreach ($kalemler as &$kalem) {
            $kalem['milyem'] = config('kuyum.milyem.' . $kalem['ayar']);
        }
        unset($kalem);
        $data['kalemler'] = $kalemler;

        if ($kalemler) {
            $ayarlar = array_values(array_unique(array_column($kalemler, 'ayar')));
            $data['ayar'] = count($ayarlar) === 1 ? $ayarlar[0] : null;
            $data['milyem'] = count($kalemler) === 1 ? $kalemler[0]['milyem'] : null;
            $data['gram'] = round(array_sum(array_column($kalemler, 'gram')), 3);
        } else {
            // Altın içermeyen fatura (yalnız hizmet/işçilik): stok etkilenmez
            $data['stok_haric'] = true;
            $warnings[] = 'Altın kalemi (ayar/gram) bulunamadı; fatura stok harici işaretlendi.';
        }

        // ---- Toplam tutarlar ----
        $malToplam = $this->amount('/Mal\s*Hizmet\s*Toplam\s*Tutarı\s*:?\s*([\d.,]+)\s*TL/u', $text);
        $data['total'] = $this->amount('/Ödenecek\s*Tutar\s*:?\s*([\d.,]+)\s*TL/u', $text);

        // KDV matrahları (yedek yol): %0 -> altın, oranlı -> işçilik
        $matrahSifir = null;
        $matrahOranli = null;
        if (preg_match_all('/KDV\s*Matrahı\s*%\s*([\d.,]+)\s+([\d.,]+)\s*TL/u', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $set) {
                if ($this->toFloat($set[1]) == 0.0) {
                    $matrahSifir = ($matrahSifir ?? 0) + $this->toFloat($set[2]);
                } else {
                    $matrahOranli = ($matrahOranli ?? 0) + $this->toFloat($set[2]);
                }
            }
        }

        $kdv = null;
        if (preg_match_all('/Hesaplanan\s*KDV\s*\(\s*%\s*[\d.,]+\s*\)\s*:?\s*([\d.,]+)\s*TL/u', $text, $m)) {
            $kdv = 0.0;
            foreach ($m[1] as $t) {
                $kdv += $this->toFloat($t);
            }
        }
        if ($kdv === null && $data['total'] !== null && $malToplam !== null) {
            $kdv = round($data['total'] - $malToplam, 2);
        }
        if ($kdv !== null && $kdv < 0) {
            $warnings[] = sprintf('KDV eksi hesaplandı (%s TL), 0 olarak alındı; önizlemede kontrol edin.', number_format($kdv, 2, ',', '.'));
            $kdv = 0.0;
        }
        $data['kdv_tutar'] = $kdv !== null ? round($kdv, 2) : null;

        // Altın toplamı: kalemlerden; yoksa %0 matrahtan
        $altin = $kalemler ? round(array_sum(array_column($kalemler, 'altin_tutar')), 2) : null;
        if ($altin === null && $matrahOranli !== null) {
            $altin = $matrahSifir;
        }

        // İşçilik: İŞÇİLİK kaleminden; yoksa oranlı matrahtan; yoksa toplam farkından
        $iscilik ??= $matrahOranli;
        if ($iscilik === null && $malToplam !== null && $altin !== null) {
            $iscilik = round($malToplam - $altin, 2);
        }
        if ($altin === null && $malToplam !== null && $iscilik !== null) {
            $altin = round($malToplam - $iscilik, 2);
        }

        $data['altin_tutar'] = $altin !== null ? round($altin, 2) : null;
        $data['iscilik_tutar'] = $iscilik !== null ? round($iscilik, 2) : null;

        foreach (['total' => 'Ödenecek tutar', 'altin_tutar' => 'Altın tutarı', 'iscilik_tutar' => 'İşçilik tutarı', 'kdv_tutar' => 'KDV tutarı'] as $key => $label) {
            if ($data[$key] === null) {
                $warnings[] = $label . ' bulunamadı.';
            }
        }

        // Tutarlılık kontrolleri
        if ($malToplam !== null && $data['altin_tutar'] !== null && $data['iscilik_tutar'] !== null) {
            $fark = abs($data['altin_tutar'] + $data['iscilik_tutar'] - $malToplam);
            if ($fark > 0.05) {
                $warnings[] = sprintf('Kalem toplamı (altın + işçilik) mal hizmet toplamıyla uyuşmuyor (fark %s TL); kontrol edin.', number_format($fark, 2, ',', '.'));
            }
        }
        if ($data['total'] !== null && $data['altin_tutar'] !== null
            && $data['iscilik_tutar'] !== null && $data['kdv_tutar'] !== null) {
            $fark = abs($data['altin_tutar'] + $data['iscilik_tutar'] + $data['kdv_tutar'] - $data['total']);
            if ($fark > 0.05) {
                $warnings[] = sprintf('Tutarlar toplamı ödenecek tutarla uyuşmuyor (fark %s TL); kontrol edin.', number_format($fark, 2, ',', '.'));
            }
        }

        // ---- Alıcı ----
        if (preg_match('/SAYIN\s*\n\s*(.+)/u', $text, $m)) {
            $data['alici'] = trim($m[1]);
        }

        // ---- Satış yeri tahmini ----
        foreach ([
            'DİANORA' => 'DİANORA',
            'TRENDYOL' => 'TRENDYOL',
            'MİLAGRON' => 'MİLAGRON',
            'ETSY' => 'ETSY',
            'ATÖLYE' => 'ATÖLYE',
            'KAPIDA' => 'KAPIDA ÖDEME',
            'HAVALE' => 'HAVALE',
        ] as $anahtar => $yer) {
            if (mb_stripos($text, $anahtar) !== false) {
                $data['satis_yeri'] = $yer;
                break;
            }
        }
        if ($direction === 'satis' && $data['satis_yeri'] === null) {
            $warnings[] = 'Satış yeri tespit edilemedi; elle seçin.';
        }

        // ---- Firma (gelen fatura: göndericinin unvanı) ----
        if ($direction === 'gelen') {
            $data['firma'] = $this->extractFirma($text);
            if ($data['firma'] === null) {
                $warnings[] = 'Firma unvanı tespit edilemedi; elle girin.';
            }
        }

        return ['data' => $data, 'warnings' => $warnings];
    }

    /**
     * Fatura satırlarını kalemlere ayırır.
     *
     * "N AYAR/Ayar ..." işaretleri altın kalemi, "İŞÇİLİK" işareti işçilik
     * satırı başlatır; her kalemin metni bir sonraki işarete (veya
     * "Mal Hizmet Toplam"a) kadar sürer. Kalem tutarı, satırdaki SON
     * "...TL" değeridir (Mal Hizmet Tutarı sütunu) — böylece birim fiyat
     * ve iskonto değerleri karışmaz (örn. İŞÇİLİK 31 Adet x 1.650TL'de
     * satır toplamı 51.150,00TL alınır).
     *
     * @return array{0: array, 1: ?float, 2: ?float, 3: array} [kalemler, iscilik, iscilikGram, uyarilar]
     */
    private function kalemleriAyikla(string $text): array
    {
        $son = preg_match('/Mal\s*Hizmet\s*Toplam/u', $text, $m, PREG_OFFSET_CAPTURE)
            ? $m[0][1]
            : strlen($text);
        $tablo = substr($text, 0, $son);

        // İşaretler: [offset, tür, ayar]
        $isaretler = [];
        if (preg_match_all('/(\d{1,2})\s*AYAR\b/iu', $tablo, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $i => $eslesme) {
                $isaretler[] = [$eslesme[1], 'altin', (int) $m[1][$i][0]];
            }
        }
        if (preg_match_all('/İŞÇİLİK|İşçilik/u', $tablo, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $eslesme) {
                $isaretler[] = [$eslesme[1], 'iscilik', null];
            }
        }
        usort($isaretler, fn ($a, $b) => $a[0] <=> $b[0]);

        $kalemler = [];
        $iscilik = null;
        $iscilikGram = null;
        $uyarilar = [];

        foreach ($isaretler as $i => [$offset, $tur, $ayar]) {
            $bitis = $isaretler[$i + 1][0] ?? strlen($tablo);
            $parca = substr($tablo, $offset, $bitis - $offset);

            // Parçadaki son "...TL" değeri = Mal Hizmet Tutarı sütunu
            $tutar = null;
            if (preg_match_all('/([\d.,]+)\s*TL/u', $parca, $tm)) {
                $tutar = $this->toFloat(end($tm[1]));
            }

            if ($tur === 'iscilik') {
                $iscilik = ($iscilik ?? 0) + ($tutar ?? 0);
                // Fason işçilikte miktar gram cinsindendir ("303,53g")
                if (preg_match('/([\d.,]+)\s*g(?:r|ram)?\b/iu', $parca, $gm)) {
                    $iscilikGram = ($iscilikGram ?? 0) + $this->toFloat($gm[1]);
                }
                continue;
            }

            $gram = null;
            if (preg_match('/([\d.,]+)\s*g(?:r|ram)?\b/iu', $parca, $gm)) {
                $gram = $this->toFloat($gm[1]);
            } else {
                $uyarilar[] = $ayar . ' ayar kaleminde gram bulunamadı; kontrol edin.';
            }
            if ($tutar === null) {
                $uyarilar[] = $ayar . ' ayar kaleminde tutar bulunamadı; kontrol edin.';
            }

            $kalemler[] = [
                'ayar' => $ayar,
                'gram' => $gram ?? 0.0,
                'altin_tutar' => $tutar ?? 0.0,
            ];
        }

        return [$kalemler, $iscilik, $iscilikGram, $uyarilar];
    }

    private function normalize(string $text): string
    {
        // soft hyphen, non-breaking space, tab
        $text = str_replace(["\xC2\xAD", "\xC2\xA0", "\t"], ['-', ' ', ' '], $text);
        $text = preg_replace('/\r\n?/', "\n", $text);

        return $text;
    }

    /** "6.351,00" -> 6351.00 ; "3.650" -> 3650.0 (TR biçimi: nokta binlik, virgül ondalık) */
    private function toFloat(string $s): float
    {
        $s = trim($s);
        if (str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return (float) $s;
    }

    private function amount(string $pattern, string $text): ?float
    {
        return preg_match($pattern, $text, $m) ? $this->toFloat($m[1]) : null;
    }

    /** Gönderici unvanı: ŞTİ/A.Ş. içeren ilk satır (gerekirse önceki satırla birleşik). */
    private function extractFirma(string $text): ?string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn ($l) => $l !== ''));
        foreach ($lines as $i => $line) {
            if (preg_match('/(LTD\.?\s*ŞTİ|A\.?Ş\.?$|A\.Ş\.|ŞİRKETİ)/u', $line)) {
                $firma = $line;
                if ($i > 0 && !str_contains($lines[$i - 1], ':')
                    && !preg_match('/^SAYIN$/u', $lines[$i - 1])
                    && mb_strtoupper($lines[$i - 1], 'UTF-8') === $lines[$i - 1]) {
                    $firma = $lines[$i - 1] . ' ' . $firma;
                }

                return $firma;
            }
        }

        return null;
    }
}
