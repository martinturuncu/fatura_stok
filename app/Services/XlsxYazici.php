<?php

namespace App\Services;

use ZipArchive;

/**
 * Bağımlılıksız, minimal .xlsx üretici (tek sayfa).
 *
 * Hücreler satır satır eklenir; metinler inline string, sayılar numerik
 * hücre olarak yazılır. Görünüm, uygulamanın web arayüzündeki tablo
 * tasarımını birebir taşır: lacivert tablo başlıkları, ince #DDD8CC
 * çizgiler, zebra desenli veri satırları, bej + altın üst çizgili
 * toplam satırları, altın alt çizgili bölüm başlıkları. Veri satırı
 * blokları otomatik algılanır (zebra deseni için); iptal satırları gri
 * ve üstü çizili, negatif sayılar kırmızı yazılır.
 */
class XlsxYazici
{
    public const DUZ = 0;            // normal metin / genel sayı (sıra, milyem)
    public const BASLIK = 1;         // bölüm başlığı: lacivert kalın + altın alt çizgi (h2)
    public const TABLO_BASLIK = 2;   // tablo başlığı: beyaz yazı, lacivert zemin
    public const TOPLAM_METIN = 3;   // toplam satırı metni: kalın, bej zemin, altın üst çizgi
    public const SAYI = 4;           // #,##0.00
    public const TOPLAM_SAYI = 5;    // #,##0.00 + toplam satırı görünümü
    public const ARA_BASLIK = 6;     // alt başlık: lacivert kalın, çizgisiz (h3)
    public const TABLO_BASLIK_S = 7; // tablo başlığı, sağa yaslı (sayı kolonu)
    public const SAYI_KALIN = 8;     // #,##0.00 + kalın (TOTAL kolonu)
    public const BASLIK_DEVAM = 9;   // bölüm başlığının altın çizgisini tablo genişliğince uzatır

    /** Zebra/çerçeve uygulanan veri hücresi stilleri */
    private const VERI_STILLERI = [self::DUZ, self::SAYI, self::SAYI_KALIN];

    private array $satirlar = [];

    public function __construct(private string $sayfaAdi)
    {
    }

    /** Metin hücresi tanımı */
    public static function m(?string $deger, int $stil = self::DUZ): array
    {
        return ['t' => 's', 'v' => $deger ?? '', 's' => $stil];
    }

    /** Sayı hücresi tanımı (null -> boş hücre) */
    public static function n(?float $deger, int $stil = self::SAYI): array
    {
        return $deger === null
            ? ['t' => 's', 'v' => '', 's' => $stil]
            : ['t' => 'n', 'v' => $deger, 's' => $stil];
    }

    public function satir(array $hucreler, bool $iptal = false): void
    {
        $this->satirlar[] = ['hucreler' => $hucreler, 'iptal' => $iptal];
    }

    public function bosSatir(int $adet = 1): void
    {
        for ($i = 0; $i < $adet; $i++) {
            $this->satirlar[] = ['hucreler' => [], 'iptal' => false];
        }
    }

    public function kaydet(string $dosyaYolu): void
    {
        $zip = new ZipArchive();
        if ($zip->open($dosyaYolu, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Excel dosyası oluşturulamadı: ' . $dosyaYolu);
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->relsKok());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relsWorkbook());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet());
        $zip->close();
    }

    private function sheet(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols><col min="1" max="1" width="19.3" customWidth="1"/>'
            . '<col min="2" max="2" width="14" customWidth="1"/>'
            . '<col min="3" max="3" width="13.6" customWidth="1"/>'
            . '<col min="4" max="4" width="12.4" customWidth="1"/>'
            . '<col min="5" max="5" width="31.3" customWidth="1"/>'
            . '<col min="6" max="6" width="24.3" customWidth="1"/>'
            . '<col min="7" max="13" width="15" customWidth="1"/>'
            . '<col min="14" max="14" width="18.6" customWidth="1"/>'
            . '<col min="15" max="15" width="14.7" customWidth="1"/></cols>'
            . '<sheetData>';

        $veriSirasi = 0; // ardışık veri satırı bloğu içindeki konum (zebra için)

        foreach ($this->satirlar as $i => $satir) {
            $satirNo = $i + 1;
            $hucreler = $satir['hucreler'];

            if (! $hucreler) {
                $veriSirasi = 0;
                $xml .= '<row r="' . $satirNo . '"/>';
                continue;
            }

            $veriSatiri = $this->veriSatiriMi($hucreler);
            $zebra = $veriSatiri && $veriSirasi % 2 === 1;
            $veriSirasi = $veriSatiri ? $veriSirasi + 1 : 0;

            $xml .= '<row r="' . $satirNo . '">';
            foreach ($hucreler as $j => $hucre) {
                $ref = $this->sutunAdi($j) . $satirNo;
                $negatif = ($hucre['t'] ?? 's') === 'n' && $hucre['v'] < 0;
                $stil = $this->stilNo($hucre['s'] ?? self::DUZ, $veriSatiri, $zebra, $satir['iptal'], $negatif);

                if (($hucre['t'] ?? 's') === 'n') {
                    $xml .= '<c r="' . $ref . '" s="' . $stil . '"><v>' . $hucre['v'] . '</v></c>';
                } else {
                    $metin = htmlspecialchars((string) $hucre['v'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $ref . '" s="' . $stil . '" t="inlineStr"><is><t xml:space="preserve">' . $metin . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    /** Tüm hücreleri veri stili taşıyan satırlar tablo gövdesi sayılır. */
    private function veriSatiriMi(array $hucreler): bool
    {
        foreach ($hucreler as $hucre) {
            if (! in_array($hucre['s'] ?? self::DUZ, self::VERI_STILLERI, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Semantik stili, satırın durumuna (zebra/iptal/negatif) göre
     * styles() içindeki cellXfs indeksine çevirir.
     */
    private function stilNo(int $stil, bool $veriSatiri, bool $zebra, bool $iptal, bool $negatif): int
    {
        if ($veriSatiri) {
            if ($stil === self::DUZ) {
                return $iptal ? ($zebra ? 8 : 7) : ($zebra ? 6 : 5);
            }
            if ($stil === self::SAYI) {
                if ($iptal) {
                    return $zebra ? 12 : 11;
                }
                if ($negatif) {
                    return $zebra ? 14 : 13;
                }

                return $zebra ? 10 : 9;
            }
            if ($stil === self::SAYI_KALIN) {
                if ($iptal) {
                    return $zebra ? 18 : 17;
                }
                if ($negatif) {
                    return $zebra ? 20 : 19;
                }

                return $zebra ? 16 : 15;
            }
        }

        return match ($stil) {
            self::BASLIK => 1,
            self::TABLO_BASLIK => 2,
            self::TOPLAM_METIN => 3,
            self::TOPLAM_SAYI => $negatif ? 23 : 22,
            self::TABLO_BASLIK_S => 21,
            self::ARA_BASLIK => 24,
            self::BASLIK_DEVAM => 25,
            default => 0,
        };
    }

    private function sutunAdi(int $indeks): string
    {
        $ad = '';
        $indeks++;
        while ($indeks > 0) {
            $indeks--;
            $ad = chr(65 + ($indeks % 26)) . $ad;
            $indeks = intdiv($indeks, 26);
        }

        return $ad;
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function relsKok(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbook(): string
    {
        $ad = htmlspecialchars($this->sayfaAdi, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $ad . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function relsWorkbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Web arayüzü paleti: lacivert #1E2A4A, altın #C9A227, çizgi #DDD8CC,
     * metin #26282E, zebra #FAF9F5, bej #EFE9D3, iptal #999999, kırmızı #B3382E.
     *
     * cellXfs dizilimi (stilNo ile eşleşir):
     *  0 genel                     13 sayı negatif
     *  1 bölüm başlığı (h2)        14 sayı negatif zebra
     *  2 tablo başlığı (sol)       15 sayı kalın
     *  3 toplam metin              16 sayı kalın zebra
     *  4 (yedek) sayı çerçevesiz   17 sayı kalın iptal
     *  5 metin                     18 sayı kalın iptal zebra
     *  6 metin zebra               19 sayı kalın negatif
     *  7 metin iptal               20 sayı kalın negatif zebra
     *  8 metin iptal zebra         21 tablo başlığı (sağ)
     *  9 sayı                      22 toplam sayı
     * 10 sayı zebra                23 toplam sayı negatif
     * 11 sayı iptal                24 ara başlık (h3)
     * 12 sayı iptal zebra          25 başlık altın çizgi devamı
     */
    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="9">'
            . '<font><sz val="10.5"/><color rgb="FF26282E"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="10.5"/><color rgb="FF26282E"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF1E2A4A"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="10.5"/><color rgb="FF1E2A4A"/><name val="Segoe UI"/></font>'
            . '<font><strike/><sz val="10.5"/><color rgb="FF999999"/><name val="Segoe UI"/></font>'
            . '<font><sz val="10.5"/><color rgb="FFB3382E"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="10.5"/><color rgb="FFB3382E"/><name val="Segoe UI"/></font>'
            . '<font><b/><strike/><sz val="10.5"/><color rgb="FF999999"/><name val="Segoe UI"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E2A4A"/><bgColor rgb="FF1E2A4A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFE9D3"/><bgColor rgb="FFEFE9D3"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFAF9F5"/><bgColor rgb="FFFAF9F5"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="4">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFDDD8CC"/></left><right style="thin"><color rgb="FFDDD8CC"/></right>'
            . '<top style="thin"><color rgb="FFDDD8CC"/></top><bottom style="thin"><color rgb="FFDDD8CC"/></bottom><diagonal/>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFDDD8CC"/></left><right style="thin"><color rgb="FFDDD8CC"/></right>'
            . '<top style="medium"><color rgb="FFC9A227"/></top><bottom style="thin"><color rgb="FFDDD8CC"/></bottom><diagonal/>'
            . '</border>'
            . '<border><left/><right/><top/><bottom style="medium"><color rgb="FFC9A227"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="26">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="3" xfId="0" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="5" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="5" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="6" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="6" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="1" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="8" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="8" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="7" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="7" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
            . '<xf numFmtId="4" fontId="1" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="4" fontId="7" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="3" xfId="0" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
