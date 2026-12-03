<?php

namespace Tests\Unit;

use App\Services\FaturaPdfParser;
use App\Services\PusulaPdfParser;
use Tests\TestCase;

class PusulaPdfParserTest extends TestCase
{
    private function parser(): PusulaPdfParser
    {
        return new PusulaPdfParser(new FaturaPdfParser());
    }

    public function test_pusula_metnini_okur(): void
    {
        $metin = <<<'TXT'
        e-Gider Pusulası
        Pusula No: 9284
        Düzenleme
        Tarihi:
        30-07-2026
        SAYIN
        Serpil taş
        1
        14 AYAR MUHTELİF TAKI İADESİ
        0,50g 3.700TL %0 %0,00 0,00TL 2.000,00TL
        2 İŞÇİLİK 1Adet 500,00TL %0 %20,00 100,00TL 500,00TL
        Mal Hizmet Toplam Tutarı 2.500,00TL
        KDV Matrahı %20.00 500,00TL
        Hesaplanan KDV(%20.00) 100,00TL
        Ödenecek Tutar 2.600,00TL
        Fatura No: KRH2026000000702
        Fatura Tarihi: 28-07-2026
        HAVALE İADE
        TXT;

        $sonuc = $this->parser()->parseText($metin);
        $data = $sonuc['data'];

        $this->assertSame('2026-07-30', $data['tarih']);
        $this->assertSame('9284', $data['pusula_no']);
        $this->assertSame(14, $data['ayar']);
        $this->assertEqualsWithDelta(0.5, $data['gram'], 0.001);
        $this->assertEqualsWithDelta(2000.00, $data['altin_tutar'], 0.01);
        $this->assertEqualsWithDelta(500.00, $data['iscilik_tutar'], 0.01);
        $this->assertEqualsWithDelta(100.00, $data['kdv_tutar'], 0.01);
        $this->assertEqualsWithDelta(2600.00, $data['total'], 0.01);
        $this->assertSame('İADE HAVALE', $data['cinsi']);
        $this->assertSame('KRH2026000000702', $data['fatura_no']);
        $this->assertSame('2026-07-28', $data['fatura_tarihi']);
    }

    public function test_bos_alanlar_uyari_verir(): void
    {
        $sonuc = $this->parser()->parseText("Alakasız bir belge\n");

        $this->assertNull($sonuc['data']['pusula_no']);
        $this->assertNull($sonuc['data']['gram']);
        $this->assertNotEmpty($sonuc['warnings']);
    }
}
