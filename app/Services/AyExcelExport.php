<?php

namespace App\Services;

use App\Services\XlsxYazici as X;

/**
 * Bir ayın tüm verisini (satış, gider pusulası, düşülecek stok, gelen
 * fatura, eldeki stok) Excel'deki ay sayfası düzeninde .xlsx üretir.
 * Görünüm web arayüzündeki ay sayfasıyla aynıdır.
 */
class AyExcelExport
{
    public function __construct(
        private AylikOzet $aylikOzet,
        private StokDurumu $stokDurumu,
    ) {
    }

    /** Dosyayı üretir, geçici dosya yolunu döner. */
    public function olustur(int $yil, int $ay): string
    {
        $veri = $this->aylikOzet->hesapla($yil, $ay);
        $eldeki = $this->stokDurumu->hesapla($yil, $ay);
        $baslik = ay_adi($ay) . ' ' . $yil;

        $x = new X($baslik);

        // ---- 1) Satış faturaları ----
        $x->satir($this->bolumBaslik($baslik . ' KESİLEN FATURA LİSTESİ', 15));
        $x->bosSatir();
        $x->satir($this->baslikSatiri([
            'SIRA', 'FATURA CİNSİ', 'FATURA TİPİ', 'TARİH', 'FATURA NO', 'ALICI', 'AYAR',
            'GRAM', 'MİLYEM', 'HAS', 'ALTIN TUTAR', 'İŞÇİLİK TUTAR', 'KDV TUTAR', 'TOTAL', 'SATIŞ YERİ',
        ], [0, 7, 8, 9, 10, 11, 12, 13]));

        foreach ($veri['satislar'] as $sira => $f) {
            $x->satir([
                X::n($sira + 1, X::DUZ),
                X::m($f->fatura_cinsi),
                X::m($f->fatura_tipi),
                X::m($f->tarih->format('d.m.Y')),
                X::m($f->fatura_no . ($f->iptal ? ' (İPTAL)' : '') . ($f->stok_haric ? ' (STOK HARİCİ)' : '')),
                X::m($f->alici),
                X::m($f->ayarGosterim()),
                X::n($f->gram),
                $f->milyem !== null ? X::n($f->milyem, X::DUZ) : X::m(''),
                X::n($f->has_gram),
                X::n($f->altin_tutar),
                X::n($f->iscilik_tutar),
                X::n($f->kdv_tutar),
                X::n($f->total, X::SAYI_KALIN),
                X::m($f->satis_yeri),
            ], (bool) $f->iptal);
        }

        $t = $veri['satisToplam'];
        $x->satir([
            X::m('TOTAL', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::n($t['gram'], X::TOPLAM_SAYI), X::m('', X::TOPLAM_METIN), X::n($t['has'], X::TOPLAM_SAYI),
            X::n($t['altin'], X::TOPLAM_SAYI), X::n($t['iscilik'], X::TOPLAM_SAYI),
            X::n($t['kdv'], X::TOPLAM_SAYI), X::n($t['total'], X::TOPLAM_SAYI), X::m('', X::TOPLAM_METIN),
        ]);

        // Ayar bazında has dökümü
        $x->bosSatir();
        $x->satir($this->baslikSatiri(['AYAR', 'GRAM', 'MİLYEM', 'HAS'], [1, 2, 3]));
        foreach ($veri['ayarDokum'] as $d) {
            $x->satir([
                X::m($d['ayar'] ? $d['ayar'] . ' AYAR' : 'AYAR BELİRSİZ'),
                X::n($d['gram']),
                $d['milyem'] !== null ? X::n($d['milyem'], X::DUZ) : X::m(''),
                X::n($d['has']),
            ]);
        }
        $x->satir([
            X::m('TOPLAM HAS', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::m('', X::TOPLAM_METIN), X::n($veri['toplamHas'], X::TOPLAM_SAYI),
        ]);

        // ---- 2) Gider pusulası ----
        $x->bosSatir(2);
        $x->satir($this->bolumBaslik('GİDER PUSULASI', 14));
        $x->satir($this->baslikSatiri([
            'SIRA', 'TARİH', 'PUSULA NO', 'AYAR', 'GRAM', 'MİLYEM', 'HAS',
            'ALTIN TUTAR', 'İŞÇİLİK', 'KDV', 'TOTAL TUTAR', 'CİNSİ', 'FATURA TARİHİ', 'FATURA NO',
        ], [0, 4, 5, 6, 7, 8, 9, 10]));

        foreach ($veri['pusulalar'] as $sira => $p) {
            $x->satir([
                X::n($sira + 1, X::DUZ),
                X::m($p->tarih->format('d.m.Y')),
                X::m($p->pusula_no . ($p->iptal ? ' (İPTAL)' : '')),
                X::m((string) $p->ayar),
                X::n($p->gram),
                $p->milyem !== null ? X::n($p->milyem, X::DUZ) : X::m(''),
                X::n($p->has_gram),
                X::n($p->altin_tutar),
                X::n($p->iscilik_tutar),
                X::n($p->kdv_tutar),
                X::n($p->total, X::SAYI_KALIN),
                X::m($p->cinsi),
                X::m($p->fatura_tarihi?->format('d.m.Y')),
                X::m($p->fatura_no),
            ], (bool) $p->iptal);
        }

        $t = $veri['pusulaToplam'];
        $x->satir([
            X::m('TOPLAM', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::n($t['gram'], X::TOPLAM_SAYI), X::m('', X::TOPLAM_METIN), X::n($t['has'], X::TOPLAM_SAYI),
            X::n($t['altin'], X::TOPLAM_SAYI), X::n($t['iscilik'], X::TOPLAM_SAYI),
            X::n($t['kdv'], X::TOPLAM_SAYI), X::n($t['total'], X::TOPLAM_SAYI),
            X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
        ]);

        // ---- 3) Düşülecek stok ----
        $x->bosSatir(2);
        $x->satir($this->bolumBaslik('DÜŞÜLECEK STOK (SATIŞ - İADE = KALAN)', 7));
        foreach ($veri['stok'] as $s) {
            $x->bosSatir();
            $x->satir([X::m($s['ayar'] ? $s['ayar'] . ' AYAR' : 'AYAR BELİRSİZ', X::ARA_BASLIK)]);
            $x->satir($this->baslikSatiri(['CİNSİ', 'GRAM', 'HAS', 'ALTIN TUTAR', 'İŞÇİLİK', 'KDV', 'TOTAL'], [1, 2, 3, 4, 5, 6]));
            foreach (['SATIŞ FATURASI' => $s['satis'], 'İADE PUSULASI' => $s['iade']] as $ad => $satirVeri) {
                $x->satir([
                    X::m($ad),
                    X::n($satirVeri['gram']), X::n($satirVeri['has']), X::n($satirVeri['altin']),
                    X::n($satirVeri['iscilik']), X::n($satirVeri['kdv']), X::n($satirVeri['total']),
                ]);
            }
            $x->satir([
                X::m('KALAN', X::TOPLAM_METIN),
                X::n($s['kalan']['gram'], X::TOPLAM_SAYI), X::n($s['kalan']['has'], X::TOPLAM_SAYI),
                X::n($s['kalan']['altin'], X::TOPLAM_SAYI), X::n($s['kalan']['iscilik'], X::TOPLAM_SAYI),
                X::n($s['kalan']['kdv'], X::TOPLAM_SAYI), X::n($s['kalan']['total'], X::TOPLAM_SAYI),
            ]);
        }

        // ---- 4) Gelen fatura ----
        $x->bosSatir(2);
        $x->satir($this->bolumBaslik('GELEN FATURA', 13));
        $x->satir($this->baslikSatiri([
            'SIRA', 'FATURA CİNSİ', 'FATURA TİPİ', 'TARİH', 'FATURA NO', 'AYAR',
            'GRAM', 'HAS', 'ALTIN TUTAR', 'İŞÇİLİK TUTAR', 'KDV TUTAR', 'TOTAL', 'FİRMA',
        ], [0, 6, 7, 8, 9, 10, 11]));

        foreach ($veri['gelenler'] as $sira => $g) {
            $x->satir([
                X::n($sira + 1, X::DUZ),
                X::m($g->fatura_cinsi),
                X::m($g->fatura_tipi),
                X::m($g->tarih->format('d.m.Y')),
                X::m($g->fatura_no . ($g->iptal ? ' (İPTAL)' : '')),
                X::m($g->ayarGosterim()),
                X::n($g->gram),
                X::n($g->has_gram),
                X::n($g->altin_tutar),
                X::n($g->iscilik_tutar),
                X::n($g->kdv_tutar),
                X::n($g->total, X::SAYI_KALIN),
                X::m($g->firma),
            ], (bool) $g->iptal);
        }

        $t = $veri['gelenToplam'];
        $x->satir([
            X::m('TOPLAM', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::n($t['gram'], X::TOPLAM_SAYI), X::n($t['has'], X::TOPLAM_SAYI),
            X::n($t['altin'], X::TOPLAM_SAYI), X::n($t['iscilik'], X::TOPLAM_SAYI),
            X::n($t['kdv'], X::TOPLAM_SAYI), X::n($t['total'], X::TOPLAM_SAYI), X::m('', X::TOPLAM_METIN),
        ]);

        // ---- 5) Eldeki stok ----
        $x->bosSatir(2);
        $x->satir($this->bolumBaslik('ELDEKİ STOK', 6));
        $x->satir($this->baslikSatiri([
            'AYAR', '+ GELEN (g)', '+ İADE (g)', '- SATIŞ (g)', 'ELDEKİ (g)', 'ELDEKİ HAS',
        ], [1, 2, 3, 4, 5]));
        foreach ($eldeki['satirlar'] as $d) {
            $x->satir([
                X::m($d['ayar'] . ' AYAR'),
                X::n($d['gelen']), X::n($d['iade']), X::n($d['satis']),
                X::n($d['mevcut'], X::SAYI_KALIN), X::n($d['mevcut_has']),
            ]);
        }
        $x->satir([
            X::m('+ ÖNCEKİ AYDAN DEVİR (HAS)', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::n($eldeki['baslangic_has'], X::TOPLAM_SAYI),
        ]);
        if (($eldeki['duzeltme_has'] ?? 0) != 0) {
            $aciklama = $eldeki['duzeltme']?->aciklama;
            $x->satir([
                X::m('± HAS DÜZELTME' . ($aciklama ? ' (' . $aciklama . ')' : ''), X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
                X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
                X::n($eldeki['duzeltme_has'], X::TOPLAM_SAYI),
            ]);
        }
        $x->satir([
            X::m('TOPLAM ELDEKİ HAS', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN), X::m('', X::TOPLAM_METIN),
            X::n($eldeki['toplam_has'], X::TOPLAM_SAYI),
        ]);

        $dosya = tempnam(sys_get_temp_dir(), 'ay_export_') . '.xlsx';
        $x->kaydet($dosya);

        return $dosya;
    }

    /** Bölüm başlığı: metin + tablo genişliğince uzayan altın alt çizgi. */
    private function bolumBaslik(string $metin, int $genislik): array
    {
        $hucreler = [X::m($metin, X::BASLIK)];
        for ($i = 1; $i < $genislik; $i++) {
            $hucreler[] = X::m('', X::BASLIK_DEVAM);
        }

        return $hucreler;
    }

    /** Tablo başlık satırı; $sagKolonlar indeksleri sayı kolonu gibi sağa yaslanır. */
    private function baslikSatiri(array $basliklar, array $sagKolonlar = []): array
    {
        return array_map(
            fn ($b, $i) => X::m($b, in_array($i, $sagKolonlar, true) ? X::TABLO_BASLIK_S : X::TABLO_BASLIK),
            $basliklar,
            array_keys($basliklar),
        );
    }
}
