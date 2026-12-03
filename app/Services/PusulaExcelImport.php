<?php

namespace App\Services;

/**
 * Kullanıcının Excel'indeki gider pusulası listesini içe aktarır.
 *
 * Beklenen düzen (ana Excel'deki bölümle aynı): başlık satırında
 * TARİH | PUSULA NO | GRAM | MİLYEM | HAS | ALTIN TUTAR | İŞÇİLİK | KDV |
 * TOTAL TUTAR | CİNSİ | FATURA TARİHİ | FATURA NO sütunları bulunur;
 * TOPLAM satırında liste biter. İPTAL yazan satırlar iptal işaretlenir.
 */
class PusulaExcelImport
{
    // Başlık adı -> alan eşlemesi (Türkçe büyük harfe göre)
    private const SUTUNLAR = [
        'TARİH' => 'tarih',
        'PUSULA NO' => 'pusula_no',
        'AYAR' => 'ayar',
        'GRAM' => 'gram',
        'MİLYEM' => 'milyem',
        'ALTIN TUTAR' => 'altin_tutar',
        'İŞÇİLİK' => 'iscilik_tutar',
        'KDV' => 'kdv_tutar',
        'TOTAL TUTAR' => 'total',
        'TOTAL' => 'total',
        'CİNSİ' => 'cinsi',
        'FATURA TARİHİ' => 'fatura_tarihi',
        'FATURA NO' => 'fatura_no',
    ];

    public function __construct(private XlsxOkuyucu $okuyucu)
    {
    }

    /**
     * @return array önizleme satırları: [['satir' => N, 'data' => [...], 'warnings' => [...]], ...]
     */
    public function parse(string $dosya): array
    {
        $satirlar = $this->okuyucu->oku($dosya);
        ksort($satirlar);

        // Başlık satırını bul (PUSULA NO içeren satır)
        $baslikSatirNo = null;
        $harita = []; // sütun harfi -> alan
        foreach ($satirlar as $no => $hucreler) {
            foreach ($hucreler as $sutun => $deger) {
                $ad = mb_strtoupper(trim((string) $deger), 'UTF-8');
                if ($ad === 'PUSULA NO') {
                    $baslikSatirNo = $no;
                    foreach ($hucreler as $s => $d) {
                        $baslik = mb_strtoupper(trim((string) $d), 'UTF-8');
                        if (isset(self::SUTUNLAR[$baslik]) && ! in_array(self::SUTUNLAR[$baslik], $harita, true)) {
                            $harita[$s] = self::SUTUNLAR[$baslik];
                        }
                    }
                    break 2;
                }
            }
        }

        if ($baslikSatirNo === null) {
            throw new \RuntimeException('Başlık satırı bulunamadı (PUSULA NO sütunu arandı). Excel düzenini kontrol edin.');
        }

        $sonuc = [];
        foreach ($satirlar as $no => $hucreler) {
            if ($no <= $baslikSatirNo) {
                continue;
            }

            $ham = [];
            foreach ($harita as $sutun => $alan) {
                if (isset($hucreler[$sutun])) {
                    $ham[$alan] = trim((string) $hucreler[$sutun]);
                }
            }

            // TOPLAM satırı = listenin sonu
            if (in_array('TOPLAM', array_map(fn ($v) => mb_strtoupper((string) $v, 'UTF-8'), $hucreler), true)) {
                break;
            }
            // Tarih ve pusula no yoksa boş/formül satırı: atla
            if (! isset($ham['tarih']) && ! isset($ham['pusula_no'])) {
                continue;
            }

            $warnings = [];
            $iptal = in_array('İPTAL', array_map(fn ($v) => mb_strtoupper((string) $v, 'UTF-8'), $hucreler), true);

            $milyem = isset($ham['milyem']) ? (float) $ham['milyem'] : null;
            $ayar = isset($ham['ayar']) ? (int) $ham['ayar'] : $this->milyemdenAyar($milyem);

            $data = [
                'tarih' => $this->tarihCevir($ham['tarih'] ?? null),
                'pusula_no' => $ham['pusula_no'] ?? null,
                'ayar' => $ayar,
                'gram' => isset($ham['gram']) ? (float) $ham['gram'] : null,
                'milyem' => $milyem !== null ? round($milyem, 4) : null,
                'altin_tutar' => isset($ham['altin_tutar']) ? (float) $ham['altin_tutar'] : null,
                'iscilik_tutar' => isset($ham['iscilik_tutar']) ? (float) $ham['iscilik_tutar'] : null,
                'kdv_tutar' => isset($ham['kdv_tutar']) ? (float) $ham['kdv_tutar'] : null,
                'total' => isset($ham['total']) ? (float) $ham['total'] : null,
                'cinsi' => $iptal ? null : ($ham['cinsi'] ?? null),
                'fatura_tarihi' => $this->tarihCevir($ham['fatura_tarihi'] ?? null),
                'fatura_no' => $iptal && ($ham['fatura_no'] ?? '') === 'İPTAL' ? null : ($ham['fatura_no'] ?? null),
                'iptal' => $iptal,
            ];

            if ($data['tarih'] === null && ! $iptal) {
                $warnings[] = 'Tarih okunamadı; elle doldurun.';
            }
            if (isset($ham['fatura_tarihi']) && $data['fatura_tarihi'] === null && ! $iptal) {
                $warnings[] = 'Fatura tarihi okunamadı ("' . $ham['fatura_tarihi'] . '"); elle doldurun.';
            }

            $sonuc[] = ['satir' => $no, 'data' => $data, 'warnings' => $warnings];
        }

        return $sonuc;
    }

    /** Excel seri tarihi (örn. 46209) -> "2026-07-06"; tanınmayan değer -> null */
    private function tarihCevir(?string $deger): ?string
    {
        if ($deger === null || $deger === '') {
            return null;
        }
        if (is_numeric($deger) && (float) $deger > 30000 && (float) $deger < 80000) {
            return gmdate('Y-m-d', (int) round(((float) $deger - 25569) * 86400));
        }
        if (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})$/', $deger, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return null;
    }

    /** 0.585 -> 14 gibi ters milyem araması */
    private function milyemdenAyar(?float $milyem): ?int
    {
        if ($milyem === null) {
            return null;
        }
        foreach (config('kuyum.milyem') as $ayar => $deger) {
            if (abs($deger - $milyem) < 0.001) {
                return $ayar;
            }
        }

        return null;
    }
}
