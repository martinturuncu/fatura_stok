<?php

namespace Tests\Unit;

use App\Services\FaturaPdfParser;
use Tests\TestCase;

class FaturaPdfParserTest extends TestCase
{
    public function test_ornek_e_arsiv_faturasini_dogru_okur(): void
    {
        $sonuc = (new FaturaPdfParser())->parseFile(base_path('tests/Fixtures/ornek_fatura.pdf'));
        $data = $sonuc['data'];

        $this->assertSame('E-ARŞİV', $data['fatura_cinsi']);
        $this->assertSame('ÖZEL MATRAH', $data['fatura_tipi']);
        $this->assertSame('KRH2026000000702', $data['fatura_no']);
        $this->assertSame('2026-07-28', $data['tarih']);
        $this->assertSame(14, $data['ayar']);
        $this->assertEqualsWithDelta(1.74, $data['gram'], 0.001);
        $this->assertEqualsWithDelta(0.585, $data['milyem'], 0.0001);
        $this->assertEqualsWithDelta(6351.00, $data['altin_tutar'], 0.01);
        $this->assertEqualsWithDelta(6004.58, $data['iscilik_tutar'], 0.01);
        $this->assertEqualsWithDelta(1200.92, $data['kdv_tutar'], 0.01);
        $this->assertEqualsWithDelta(13556.50, $data['total'], 0.01);
        $this->assertSame('DİANORA', $data['satis_yeri']);
        $this->assertSame('Serpil taş', $data['alici']);

        $this->assertCount(1, $data['kalemler']);
        $this->assertSame(14, $data['kalemler'][0]['ayar']);
        $this->assertEqualsWithDelta(1.74, $data['kalemler'][0]['gram'], 0.001);
        $this->assertEqualsWithDelta(6351.00, $data['kalemler'][0]['altin_tutar'], 0.01);
    }

    public function test_coklu_ayarli_faturayi_kalem_kalem_okur(): void
    {
        $sonuc = (new FaturaPdfParser())->parseFile(base_path('tests/Fixtures/ornek_fatura_coklu_ayar.pdf'));
        $data = $sonuc['data'];

        $this->assertSame('E-ARŞİV', $data['fatura_cinsi']);
        $this->assertSame('İSTİSNA', $data['fatura_tipi']);
        $this->assertSame('KRH2026000000640', $data['fatura_no']);
        $this->assertSame('2026-07-14', $data['tarih']);

        // İki ayrı ayar kalemi: 8 ayar 68,95g ve 14 ayar 8,9g
        $this->assertCount(2, $data['kalemler']);
        $this->assertSame(8, $data['kalemler'][0]['ayar']);
        $this->assertEqualsWithDelta(68.95, $data['kalemler'][0]['gram'], 0.001);
        $this->assertEqualsWithDelta(142519.65, $data['kalemler'][0]['altin_tutar'], 0.01);
        $this->assertEqualsWithDelta(0.333, $data['kalemler'][0]['milyem'], 0.0001);
        $this->assertSame(14, $data['kalemler'][1]['ayar']);
        $this->assertEqualsWithDelta(8.9, $data['kalemler'][1]['gram'], 0.001);
        $this->assertEqualsWithDelta(32324.80, $data['kalemler'][1]['altin_tutar'], 0.01);

        // Karışık ayar: fatura düzeyinde tek ayar yok, gram toplamı var
        $this->assertNull($data['ayar']);
        $this->assertEqualsWithDelta(77.85, $data['gram'], 0.001);

        // İşçilik 31 Adet x 1.650 = 51.150 (birim fiyat değil satır toplamı!)
        $this->assertEqualsWithDelta(51150.00, $data['iscilik_tutar'], 0.01);
        $this->assertEqualsWithDelta(174844.45, $data['altin_tutar'], 0.01);
        $this->assertEqualsWithDelta(0.0, $data['kdv_tutar'], 0.01);
        $this->assertEqualsWithDelta(225994.45, $data['total'], 0.01);

        // "ATÖLYEDEN SATIŞ" ibaresinden satış yeri
        $this->assertSame('ATÖLYE', $data['satis_yeri']);
    }

    public function test_fason_iscilik_faturasinda_grami_iscilikten_ayari_nottan_okur(): void
    {
        $sonuc = (new FaturaPdfParser())->parseFile(base_path('tests/Fixtures/ornek_iscilik_faturasi.pdf'));
        $data = $sonuc['data'];

        $this->assertSame('E-FATURA', $data['fatura_cinsi']);
        $this->assertSame('NORMAL', $data['fatura_tipi']); // Fatura Tipi: SATIS
        $this->assertSame('KRN2026000000018', $data['fatura_no']);
        $this->assertSame('2026-07-15', $data['tarih']);

        // Altın kalemi yok; gram İŞÇİLİK kaleminden (303,53g), ayar nottaki
        // "303,53 GRAM 14 AYAR" kalıbından (22 AYAR HURDA satırına takılmadan)
        $this->assertEqualsWithDelta(303.53, $data['gram'], 0.001);
        $this->assertSame(14, $data['ayar']);
        $this->assertEqualsWithDelta(0.585, $data['milyem'], 0.0001);
        $this->assertEqualsWithDelta(0.0, $data['altin_tutar'], 0.01);
        $this->assertEqualsWithDelta(106235.50, $data['iscilik_tutar'], 0.01);
        $this->assertEqualsWithDelta(21247.10, $data['kdv_tutar'], 0.01);
        $this->assertEqualsWithDelta(127482.60, $data['total'], 0.01);
        $this->assertSame('ATÖLYE', $data['satis_yeri']);

        // Fason işçilik: altın müşterinin, stok hesaplarına katılmamalı
        $this->assertTrue($data['stok_haric']);
    }

    public function test_istisna_faturasinda_iscilik_kaleminden_okur(): void
    {
        $metin = <<<'TXT'
        e-Arşiv Fatura
        Fatura No: KRH2026000000999
        Fatura Tipi: ISTISNA
        Düzenleme
        Tarihi:
        05-07-2026
        1
        14 AYAR KOLYE
        0,75g 3.700TL %0 %0,00 0,00TL 2.775,00TL
        2 İŞÇİLİK 1Adet 4.725,00TL %0 %0,00 0,00TL 4.725,00TL
        Mal Hizmet Toplam Tutarı 7.500,00TL
        Toplam İskonto 0,00TL
        KDV Matrahı %0.00 7.500,00TL
        Hesaplanan KDV(%0.00) 0,00TL
        Vergiler Dahil Toplam Tutar 7.500,00TL
        Ödenecek Tutar 7.500,00TL
        TXT;

        $data = (new FaturaPdfParser())->parseText($metin)['data'];

        $this->assertSame('İSTİSNA', $data['fatura_tipi']);
        $this->assertSame(14, $data['ayar']);
        $this->assertEqualsWithDelta(0.75, $data['gram'], 0.001);
        $this->assertEqualsWithDelta(4725.00, $data['iscilik_tutar'], 0.01);
        $this->assertEqualsWithDelta(2775.00, $data['altin_tutar'], 0.01);
        $this->assertEqualsWithDelta(0.0, $data['kdv_tutar'], 0.01);
        $this->assertEqualsWithDelta(7500.00, $data['total'], 0.01);
    }

    public function test_tr_sayi_bicimini_dogru_cevirir(): void
    {
        $parser = new FaturaPdfParser();
        $metod = new \ReflectionMethod($parser, 'toFloat');

        $this->assertSame(6351.0, $metod->invoke($parser, '6.351,00'));
        $this->assertSame(3650.0, $metod->invoke($parser, '3.650'));
        $this->assertSame(1200.92, $metod->invoke($parser, '1.200,92'));
        $this->assertSame(1.74, $metod->invoke($parser, '1,74'));
        $this->assertSame(0.5, $metod->invoke($parser, '0,50'));
        $this->assertSame(13556.5, $metod->invoke($parser, '13.556,50'));
    }
}
