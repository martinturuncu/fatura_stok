<?php

namespace Tests\Feature;

use App\Models\GiderPusulasi;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UygulamaTest extends TestCase
{
    use RefreshDatabase;

    private function satisOlustur(array $ekstra = []): Invoice
    {
        return Invoice::create(array_merge([
            'direction' => 'satis',
            'fatura_cinsi' => 'E-ARŞİV',
            'fatura_tipi' => 'ÖZEL MATRAH',
            'tarih' => '2026-07-28',
            'fatura_no' => 'KRH2026000000702',
            'ayar' => 14,
            'gram' => 1.74,
            'milyem' => 0.585,
            'altin_tutar' => 6351.00,
            'iscilik_tutar' => 6004.58,
            'kdv_tutar' => 1200.92,
            'total' => 13556.50,
            'satis_yeri' => 'DİANORA',
            'source' => 'manuel',
        ], $ekstra));
    }

    public function test_ana_sayfa_gecerli_aya_yonlendirir(): void
    {
        $this->get('/')->assertRedirect(route('ay.show', ['yil' => now()->year, 'ay' => now()->month]));
    }

    public function test_aylik_sayfa_faturalari_ve_toplamlari_gosterir(): void
    {
        $this->satisOlustur();
        $this->satisOlustur(['fatura_no' => 'KRH2026000000703', 'gram' => 2.0, 'total' => 10000]);

        $cevap = $this->get('/ay/2026/7');

        $cevap->assertOk();
        $cevap->assertSee('TEMMUZ 2026 KESİLEN FATURA LİSTESİ');
        $cevap->assertSee('KRH2026000000702');
        $cevap->assertSee('KRH2026000000703');
        // TOTAL: 13.556,50 + 10.000,00 = 23.556,50
        $cevap->assertSee('23.556,50');
        // TOPLAM HAS: (1.74 + 2.0) * 0.585 = 2.1879
        $cevap->assertSee('2,19');
    }

    public function test_ay_sonu_tarihli_fatura_aylik_ve_yillik_sayfada_gorunur(): void
    {
        $this->satisOlustur(['tarih' => '2026-07-31', 'fatura_no' => 'KRH2026000000705']);
        GiderPusulasi::create([
            'tarih' => '2026-07-31', 'pusula_no' => '9310', 'ayar' => 14,
            'gram' => 0.3, 'milyem' => 0.585, 'total' => 1000, 'cinsi' => 'İADE',
        ]);

        $cevap = $this->get('/ay/2026/7');
        $cevap->assertSee('KRH2026000000705');
        $cevap->assertSee('9310');

        $this->get('/ay/2026/6')->assertDontSee('KRH2026000000705');
        $this->get('/ay/2026/8')->assertDontSee('KRH2026000000705');

        // 31 Aralık tarihli fatura yıllık toplama dahil olmalı:
        // 13.556,50 (31 Tem) + 13.556,50 (31 Ara) = 27.113,00
        $this->satisOlustur(['tarih' => '2026-12-31', 'fatura_no' => 'KRH2026000000900']);
        $this->get('/yil/2026')->assertSee('27.113,00');
    }

    public function test_has_gram_otomatik_hesaplanir(): void
    {
        $fatura = $this->satisOlustur();

        $this->assertEqualsWithDelta(1.74 * 0.585, $fatura->has_gram, 0.001);
    }

    public function test_manuel_fatura_eklenebilir(): void
    {
        $cevap = $this->post('/fatura', [
            'direction' => 'satis',
            'fatura_cinsi' => 'E-ARŞİV',
            'fatura_tipi' => 'ÖZEL MATRAH',
            'tarih' => '2026-07-15',
            'fatura_no' => 'KRH2026000000800',
            'kalemler' => [
                ['ayar' => 14, 'gram' => 1.0, 'milyem' => 0.585, 'altin_tutar' => 4000],
            ],
            'iscilik_tutar' => 1000,
            'kdv_tutar' => 200,
            'total' => 5200,
            'satis_yeri' => 'ATÖLYE',
        ]);

        $cevap->assertRedirect(route('ay.show', ['yil' => 2026, 'ay' => 7]));
        $this->assertDatabaseHas('invoices', ['fatura_no' => 'KRH2026000000800', 'direction' => 'satis']);

        $fatura = Invoice::where('fatura_no', 'KRH2026000000800')->first();
        $this->assertCount(1, $fatura->kalemler);
        $this->assertEqualsWithDelta(4000, $fatura->altin_tutar, 0.01);
    }

    public function test_coklu_ayarli_manuel_fatura_eklenebilir(): void
    {
        $this->post('/fatura', [
            'direction' => 'satis',
            'fatura_cinsi' => 'E-ARŞİV',
            'fatura_tipi' => 'İSTİSNA',
            'tarih' => '2026-07-14',
            'fatura_no' => 'KRH2026000000640',
            'kalemler' => [
                ['ayar' => 8, 'gram' => 68.95, 'milyem' => 0.333, 'altin_tutar' => 142519.65],
                ['ayar' => 14, 'gram' => 8.9, 'milyem' => 0.585, 'altin_tutar' => 32324.80],
            ],
            'iscilik_tutar' => 51150,
            'kdv_tutar' => 0,
            'total' => 225994.45,
            'satis_yeri' => 'ATÖLYE',
        ])->assertSessionHasNoErrors();

        $fatura = Invoice::where('fatura_no', 'KRH2026000000640')->first();
        $this->assertCount(2, $fatura->kalemler);
        $this->assertNull($fatura->ayar); // karışık ayar
        $this->assertEqualsWithDelta(77.85, $fatura->gram, 0.001);
        $this->assertEqualsWithDelta(174844.45, $fatura->altin_tutar, 0.01);
        // has: 68.95*0.333 + 8.9*0.585 = 22.96035 + 5.2065 = 28.16685
        $this->assertEqualsWithDelta(28.1669, $fatura->has_gram, 0.001);

        // Aylık sayfada karışık ayar "8+14" görünür, stokta iki ayar bölümü olur
        $cevap = $this->get('/ay/2026/7');
        $cevap->assertSee('8+14');
        $cevap->assertSee('8 AYAR');
        $cevap->assertSee('14 AYAR');
    }

    public function test_ayni_tarihte_mukerrer_fatura_no_engellenir(): void
    {
        $this->satisOlustur();

        $cevap = $this->post('/fatura', [
            'direction' => 'satis',
            'fatura_cinsi' => 'E-ARŞİV',
            'tarih' => '2026-07-28',
            'fatura_no' => 'KRH2026000000702',
            'kalemler' => [['ayar' => 14, 'gram' => 1, 'altin_tutar' => 1000]],
        ]);

        $cevap->assertSessionHasErrors('fatura_no');
        $this->assertSame(1, Invoice::count());
    }

    public function test_farkli_tarihte_ayni_fatura_no_kullanilabilir(): void
    {
        $this->satisOlustur();

        $this->post('/fatura', [
            'direction' => 'satis',
            'fatura_cinsi' => 'E-ARŞİV',
            'tarih' => '2026-09-08',
            'fatura_no' => 'KRH2026000000702',
            'kalemler' => [['ayar' => 14, 'gram' => 1, 'altin_tutar' => 1000]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Invoice::count());
    }

    public function test_farkli_seride_ayni_fatura_no_kullanilabilir(): void
    {
        $this->satisOlustur();

        $this->post('/fatura', [
            'direction' => 'satis',
            'fatura_cinsi' => 'E-FATURA',
            'tarih' => '2026-07-29',
            'fatura_no' => 'KRH2026000000702',
            'kalemler' => [['ayar' => 14, 'gram' => 1, 'altin_tutar' => 1000]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Invoice::count());
    }

    public function test_gider_pusulasi_eklenir_ve_stok_ozetine_yansir(): void
    {
        $this->satisOlustur();

        $this->post('/pusula', [
            'tarih' => '2026-07-30',
            'pusula_no' => '9300',
            'ayar' => 14,
            'gram' => 0.5,
            'milyem' => 0.585,
            'altin_tutar' => 2000,
            'iscilik_tutar' => 500,
            'kdv_tutar' => 100,
            'total' => 2600,
            'cinsi' => 'İADE HAVALE',
        ])->assertRedirect(route('ay.show', ['yil' => 2026, 'ay' => 7]));

        $cevap = $this->get('/ay/2026/7');
        $cevap->assertSee('GİDER PUSULASI');
        $cevap->assertSee('DÜŞÜLECEK STOK');
        // Kalan total: 13.556,50 - 2.600,00 = 10.956,50
        $cevap->assertSee('10.956,50');
        // Kalan gram: 1,74 - 0,50 = 1,24
        $cevap->assertSee('1,24');
    }

    public function test_iptal_kayitlar_toplamlara_katilmaz(): void
    {
        $this->satisOlustur();
        $this->satisOlustur(['fatura_no' => 'KRH2026000000710', 'total' => 99999, 'iptal' => true]);

        $cevap = $this->get('/ay/2026/7');
        // Toplam yalnızca aktif faturayı içermeli
        $cevap->assertSee('13.556,50');
        $cevap->assertDontSee('113.555,50'); // 13.556,50 + 99.999,00 olsaydı
    }

    public function test_stok_haric_fatura_has_ve_stok_hesaplarina_katilmaz(): void
    {
        // Normal satış: 1.74g 14 ayar
        $normal = $this->satisOlustur();
        $normal->kalemleriKaydet([['ayar' => 14, 'gram' => 1.74, 'milyem' => 0.585, 'altin_tutar' => 6351]]);

        // Fason işçilik: 303.53g ama stok harici
        $fason = $this->satisOlustur([
            'fatura_no' => 'KRN2026000000018', 'fatura_cinsi' => 'E-FATURA',
            'iscilik_tutar' => 106235.50, 'kdv_tutar' => 21247.10,
            'total' => 127482.60, 'altin_tutar' => 0, 'stok_haric' => true,
        ]);
        $fason->kalemleriKaydet([['ayar' => 14, 'gram' => 303.53, 'milyem' => 0.585, 'altin_tutar' => 0]]);

        // Başlangıç stoğu 100g has
        $this->post('/stok', ['has' => 100]);

        // Aylık sayfa: TOPLAM HAS yalnızca normal satıştan (1.74*0.585=1.02);
        // fason dahil olsaydı ~178.58 olurdu
        $cevap = $this->get('/ay/2026/7');
        $cevap->assertSee('STOK HARİCİ');
        $cevap->assertDontSee('178,58');

        // Toplam eldeki has: 100 - 1,74*0,585 = 98,98 (303,53 düşülmemeli)
        $stokSayfasi = $this->get('/stok');
        $stokSayfasi->assertSee('98,98');
        $stokSayfasi->assertDontSee('-78,58'); // fason da düşülseydi 100 - 178,58 olurdu
    }

    public function test_baslangic_stogu_girilir_ve_stok_durumu_hesaplanir(): void
    {
        // Başlangıç stoğu: 100g has
        $this->post('/stok', ['has' => 100])->assertRedirect(route('stok.show'));

        // Satış (1.74g) + iade (0.5g) hareketleri
        $fatura = $this->satisOlustur();
        $fatura->kalemleriKaydet([['ayar' => 14, 'gram' => 1.74, 'milyem' => 0.585, 'altin_tutar' => 6351]]);
        GiderPusulasi::create([
            'tarih' => '2026-07-30', 'ayar' => 14, 'gram' => 0.5,
            'milyem' => 0.585, 'total' => 2600, 'cinsi' => 'İADE',
        ]);

        $cevap = $this->get('/stok');
        $cevap->assertOk();
        // 14 ayar eldeki (g): 0,50 - 1,74 = -1,24
        $cevap->assertSee('-1,24');
        // Toplam eldeki has: 100 + (0,50 - 1,74) * 0,585 = 99,27
        $cevap->assertSee('99,27');
    }

    public function test_ay_sayfasinda_onceki_aylarin_stogu_devreder(): void
    {
        $this->post('/stok', ['has' => 100]);

        // Temmuz satışı: 1,74g 14 ayar → 1,02 has düşer
        $temmuz = $this->satisOlustur();
        $temmuz->kalemleriKaydet([['ayar' => 14, 'gram' => 1.74, 'milyem' => 0.585, 'altin_tutar' => 6351]]);

        // Ağustos: kendi hareketi + devir 100 → toplam 98,98
        $agustos = $this->get('/ay/2026/8')->getContent();
        $this->assertStringContainsString('ÖNCEKİ AYDAN DEVİR', $agustos);
        $this->assertStringContainsString('98,98', $agustos);
        $this->assertStringNotContainsString('1,74', $agustos); // temmuz hareketi ağustosta görünmez

        // Eylül satışı: 1g 14 ayar → 0,585 has; devir 98,98 → toplam 98,40
        $this->satisOlustur(['tarih' => '2026-09-10', 'fatura_no' => 'KRH2026000000900'])
            ->kalemleriKaydet([['ayar' => 14, 'gram' => 1, 'milyem' => 0.585, 'altin_tutar' => 3000]]);
        $eylul = $this->get('/ay/2026/9');
        $eylul->assertSee('98,98');
        $eylul->assertSee('98,40');
    }

    public function test_baslangic_stogu_tek_has_degeri_olarak_kaydedilir(): void
    {
        $this->post('/stok', ['has' => 50]);
        $this->assertSame(50.0, \App\Models\StokBaslangic::deger());

        // Tekrar kaydetmek yeni satır açmaz, mevcut değeri günceller
        $this->post('/stok', ['has' => 100]);
        $this->assertSame(1, \App\Models\StokBaslangic::count());
        $this->assertSame(100.0, \App\Models\StokBaslangic::deger());
    }

    public function test_yillik_ozet_acilir(): void
    {
        $this->satisOlustur();

        $cevap = $this->get('/yil/2026');
        $cevap->assertOk();
        $cevap->assertSee('2026 YILLIK ÖZET');
        $cevap->assertSee('TEMMUZ');
        $cevap->assertSee('13.556,50');
    }

    public function test_pusula_excel_listesi_ice_aktarilir(): void
    {
        $xlsx = new \Illuminate\Http\Testing\File(
            'gider_pusulasi.xlsx',
            fopen(base_path('tests/Fixtures/ornek_gider_pusulasi.xlsx'), 'r')
        );

        $cevap = $this->post('/fatura/yukle', ['yon' => 'pusula', 'pdfler' => [$xlsx]]);

        $cevap->assertOk();
        $cevap->assertSee('Okunan Gider Pusulaları');
        // Satırlar: 9277 (06.07.2026, İADE HAVALE) ... 9283; İPTAL satırı 9278
        $cevap->assertSee('9277');
        $cevap->assertSee('9283');
        $cevap->assertSee('2026-07-06'); // 46209 seri tarihi
        $cevap->assertSee('İADE HAVALE');
        $cevap->assertSee('KRH2026000000597');
        // TOPLAM satırı önizlemeye girmemeli
        $cevap->assertDontSee('rows[8]'); // 7 veri satırı (0-6) olmalı

        // Önizlemeden kaydet: iki satırı kaydet (biri iptal)
        $this->post('/pusula/yukle/kaydet', [
            'rows' => [
                [
                    'kaydet' => '1', 'tmp_path' => '', 'tarih' => '2026-07-06',
                    'pusula_no' => '9277', 'ayar' => 14, 'gram' => 0.78, 'milyem' => 0.585,
                    'altin_tutar' => 2769, 'iscilik_tutar' => 4180, 'kdv_tutar' => 836,
                    'total' => 7785, 'cinsi' => 'İADE HAVALE', 'fatura_no' => 'KRH2026000000597',
                ],
                [
                    'kaydet' => '1', 'tmp_path' => '', 'tarih' => '2026-07-07',
                    'pusula_no' => '9278', 'iptal' => '1',
                ],
            ],
        ])->assertRedirect(route('ay.show', ['yil' => 2026, 'ay' => 7]));

        $this->assertSame(2, GiderPusulasi::count());
        $this->assertTrue(GiderPusulasi::where('pusula_no', '9278')->first()->iptal);
        $this->assertEqualsWithDelta(0.4563, GiderPusulasi::where('pusula_no', '9277')->first()->has_gram, 0.001);
    }

    public function test_bos_sayisal_alanli_iptal_pusulasi_kaydedilebilir(): void
    {
        // İPTAL satırında gram/tutar alanları tamamen boş gelir; NULL yerine 0 yazılmalı
        $this->post('/pusula/yukle/kaydet', [
            'rows' => [[
                'kaydet' => '1', 'tmp_path' => '', 'tarih' => '2026-07-07',
                'pusula_no' => '9278', 'cinsi' => 'İPTAL', 'iptal' => '1',
                'gram' => null, 'milyem' => null, 'altin_tutar' => null,
                'iscilik_tutar' => null, 'kdv_tutar' => null, 'total' => null,
            ]],
        ])->assertRedirect(route('ay.show', ['yil' => 2026, 'ay' => 7]));

        $pusula = GiderPusulasi::where('pusula_no', '9278')->first();
        $this->assertNotNull($pusula);
        $this->assertSame(0.0, $pusula->gram);
        $this->assertTrue($pusula->iptal);
    }

    public function test_pusula_pdf_onizleme_ve_kaydet_calisir(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        // Önizleme: pusula türüyle PDF yükle (elimizde pusula örneği yok,
        // fatura PDF'i ile akışın çalıştığı ve alanların geldiği doğrulanır)
        $pdf = new \Illuminate\Http\Testing\File(
            'pusula.pdf',
            fopen(base_path('tests/Fixtures/ornek_fatura.pdf'), 'r')
        );

        $cevap = $this->post('/fatura/yukle', ['yon' => 'pusula', 'pdfler' => [$pdf]]);
        $cevap->assertOk();
        $cevap->assertSee('Okunan Gider Pusulaları');
        $cevap->assertSee('İADE DİANORA'); // kanal tahmininden cinsi önerisi

        // Kaydet: önizlemeden gelen satır
        $tmp = \Illuminate\Support\Facades\Storage::files('faturalar/tmp')[0];
        $this->post('/pusula/yukle/kaydet', [
            'rows' => [[
                'kaydet' => '1',
                'tmp_path' => $tmp,
                'tarih' => '2026-07-29',
                'pusula_no' => '9284',
                'ayar' => 14,
                'gram' => 1.74,
                'milyem' => 0.585,
                'altin_tutar' => 6351,
                'iscilik_tutar' => 6004.58,
                'kdv_tutar' => 1200.92,
                'total' => 13556.5,
                'cinsi' => 'İADE',
                'fatura_no' => 'KRH2026000000702',
            ]],
        ])->assertRedirect(route('ay.show', ['yil' => 2026, 'ay' => 7]));

        $pusula = GiderPusulasi::where('pusula_no', '9284')->first();
        $this->assertNotNull($pusula);
        $this->assertNotNull($pusula->pdf_path);
        \Illuminate\Support\Facades\Storage::assertExists($pusula->pdf_path);

        // Kayıtlı PDF görüntülenebilir
        $this->get('/pusula/' . $pusula->id . '/pdf')->assertOk();
    }

    public function test_aylik_excel_indirilir_ve_gecerli_xlsx_olur(): void
    {
        $fatura = $this->satisOlustur();
        $fatura->kalemleriKaydet([['ayar' => 14, 'gram' => 1.74, 'milyem' => 0.585, 'altin_tutar' => 6351]]);
        GiderPusulasi::create([
            'tarih' => '2026-07-30', 'pusula_no' => '9300', 'ayar' => 14,
            'gram' => 0.5, 'milyem' => 0.585, 'total' => 2600, 'cinsi' => 'İADE HAVALE',
        ]);

        $cevap = $this->get('/ay/2026/7/excel');
        $cevap->assertOk();
        $cevap->assertDownload('TEMMUZ_2026.xlsx');

        // Dosya geçerli bir xlsx mi ve beklenen veriyi içeriyor mu?
        $gecici = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($gecici, $cevap->getFile()->getContent());

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($gecici) === true, 'xlsx arşivi açılamadı');
        $sayfa = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($sayfa);
        $this->assertNotFalse(simplexml_load_string($sayfa), 'sayfa XML geçersiz');
        $this->assertStringContainsString('TEMMUZ 2026 KESİLEN FATURA LİSTESİ', $sayfa);
        $this->assertStringContainsString('KRH2026000000702', $sayfa);
        $this->assertStringContainsString('GİDER PUSULASI', $sayfa);
        $this->assertStringContainsString('9300', $sayfa);
        $this->assertStringContainsString('DÜŞÜLECEK STOK', $sayfa);
        $this->assertStringContainsString('GELEN FATURA', $sayfa);
        $this->assertStringContainsString('ELDEKİ STOK', $sayfa);
        $zip->close();
        unlink($gecici);
    }

    public function test_pdf_yukleme_onizleme_calisir(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $pdf = new \Illuminate\Http\Testing\File(
            'ornek_fatura.pdf',
            fopen(base_path('tests/Fixtures/ornek_fatura.pdf'), 'r')
        );

        $cevap = $this->post('/fatura/yukle', [
            'yon' => 'satis',
            'pdfler' => [$pdf],
        ]);

        $cevap->assertOk();
        $cevap->assertSee('KRH2026000000702');
        $cevap->assertSee('DİANORA');
    }
}
