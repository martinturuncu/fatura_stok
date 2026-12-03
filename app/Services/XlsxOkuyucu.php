<?php

namespace App\Services;

use ZipArchive;

/**
 * Bağımlılıksız, minimal .xlsx okuyucu: ilk sayfayı
 * [satırNo => [sütunHarfi => değer]] biçiminde döner.
 */
class XlsxOkuyucu
{
    public function oku(string $dosya): array
    {
        $zip = new ZipArchive();
        if ($zip->open($dosya) !== true) {
            throw new \RuntimeException('Excel dosyası açılamadı.');
        }

        // Paylaşılan metinler
        $shared = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($ss);
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $shared[] = (string) $si->t;
                } else {
                    $parcali = '';
                    foreach ($si->r as $r) {
                        $parcali .= (string) $r->t;
                    }
                    $shared[] = $parcali;
                }
            }
        }

        // İlk sayfanın hedefini bul
        $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $rels = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string) $rel['Id']] = (string) $rel['Target'];
        }
        $ilkSayfa = $wb->sheets->sheet[0];
        $rid = (string) $ilkSayfa->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $hedef = $relMap[$rid] ?? 'worksheets/sheet1.xml';
        if (! str_starts_with($hedef, 'xl/')) {
            $hedef = 'xl/' . ltrim($hedef, '/');
        }

        $veri = $zip->getFromName($hedef);
        $zip->close();
        if ($veri === false) {
            throw new \RuntimeException('Excel sayfası okunamadı.');
        }

        $sx = simplexml_load_string($veri);
        $satirlar = [];
        foreach ($sx->sheetData->row as $row) {
            $satirNo = (int) $row['r'];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $sutun = preg_replace('/\d+/', '', $ref);
                $tip = (string) $c['t'];
                $deger = isset($c->v) ? (string) $c->v : (isset($c->is->t) ? (string) $c->is->t : '');
                if ($tip === 's') {
                    $deger = $shared[(int) $deger] ?? $deger;
                }
                if ($deger !== '') {
                    $satirlar[$satirNo][$sutun] = $deger;
                }
            }
        }

        return $satirlar;
    }
}
