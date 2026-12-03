<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

/**
 * Gider pusulası PDF'lerinden alanları çıkarır.
 *
 * Fatura parser'ının kalem/tutar mantığını yeniden kullanır; pusulaya özgü
 * alanları (pusula no, iade edilen fatura no/tarihi, cinsi) ayrıca arar.
 * Bulunamayan alanlar boş döner; önizlemede elle doldurulur.
 */
class PusulaPdfParser
{
    public function __construct(private FaturaPdfParser $faturaParser)
    {
    }

    public function parseFile(string $path): array
    {
        $text = (new Parser())->parseFile($path)->getText();

        return $this->parseText($text);
    }

    public function parseText(string $text): array
    {
        $text = str_replace(["\xC2\xAD", "\xC2\xA0", "\t"], ['-', ' ', ' '], $text);
        $text = preg_replace('/\r\n?/', "\n", $text);

        // Ortak alanlar (tarih, kalemler, tutarlar, kanal) fatura parser'ından
        $fatura = $this->faturaParser->parseText($text)['data'];

        $warnings = [];
        $data = [
            'tarih' => $fatura['tarih'],
            'pusula_no' => null,
            'ayar' => $fatura['ayar'],
            'gram' => $fatura['gram'],
            'milyem' => $fatura['milyem'],
            'altin_tutar' => $fatura['altin_tutar'],
            'iscilik_tutar' => $fatura['iscilik_tutar'],
            'kdv_tutar' => $fatura['kdv_tutar'],
            'total' => $fatura['total'],
            'cinsi' => $fatura['satis_yeri'] ? 'İADE ' . $fatura['satis_yeri'] : 'İADE',
            'fatura_no' => null,
            'fatura_tarihi' => null,
        ];

        // Birden çok ayar varsa pusula tek ayar tuttuğundan uyar
        if (count($fatura['kalemler'] ?? []) > 1 && $data['ayar'] === null) {
            $warnings[] = 'Pusulada birden fazla ayar kalemi görünüyor; ayar ve gramı kontrol edin.';
        }

        // ---- Pusula no ----
        if (preg_match('/(?:Pusula|Sıra|Seri\s*-?\s*Sıra)\s*No\s*:?\s*([A-Z0-9-]{1,20})/iu', $text, $m)) {
            $data['pusula_no'] = $m[1];
        } elseif (preg_match('/G[İI]DER\s*PUSULASI.{0,120}?No\s*:?\s*([A-Z0-9-]{1,20})/isu', $text, $m)) {
            $data['pusula_no'] = $m[1];
        }

        // ---- İade edilen fatura ----
        if (preg_match('/Fatura\s*No\s*:?\s*([A-Z0-9]{6,20})/u', $text, $m)) {
            $data['fatura_no'] = $m[1];
        } elseif (preg_match('/\b([A-Z]{2,4}\d{13,16})\b/u', $text, $m)) {
            $data['fatura_no'] = $m[1];
        }
        if (preg_match('/Fatura\s*Tarihi\s*:?\s*(\d{2})[-.\/](\d{2})[-.\/](\d{4})/su', $text, $m)) {
            $data['fatura_tarihi'] = sprintf('%s-%s-%s', $m[3], $m[2], $m[1]);
        }

        // ---- Uyarılar ----
        foreach ([
            'tarih' => 'Tarih',
            'pusula_no' => 'Pusula no',
            'gram' => 'Gram',
            'total' => 'Toplam tutar',
        ] as $key => $label) {
            if ($data[$key] === null) {
                $warnings[] = $label . ' bulunamadı; elle doldurun.';
            }
        }

        return ['data' => $data, 'warnings' => $warnings];
    }
}
