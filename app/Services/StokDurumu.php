<?php

namespace App\Services;

use App\Models\GiderPusulasi;
use App\Models\InvoiceKalem;
use App\Models\StokBaslangic;
use App\Models\StokDuzeltme;

/**
 * Eldeki stok: hareketler ayar bazında (Gelen fatura + İade − Satış),
 * başlangıç stoğu tek bir has değeri olarak toplama eklenir.
 *
 * Ay verilirse yalnızca o ayın hareketleri satırlarda görünür; önceki
 * ayların bakiyesi (başlangıç + önceki hareketler + önceki düzeltmeler) "devir" olarak eklenir.
 * O ayın has düzeltmesi (+ / −) en sonda toplama eklenir ve sonraki aylara devirle geçer.
 */
class StokDurumu
{
    public function hesapla(?int $yil = null, ?int $ay = null): array
    {
        $baslangicHas = StokBaslangic::deger();

        if ($yil === null || $ay === null) {
            $satirlar = $this->hareketler(null, null);
            $hareketHas = (float) $satirlar->sum('mevcut_has');
            $duzeltmeHas = StokDuzeltme::toplam();

            return [
                'satirlar' => $satirlar,
                'baslangic_has' => $baslangicHas,
                'hareket_has' => $hareketHas,
                'duzeltme_has' => $duzeltmeHas,
                'duzeltme' => null,
                'toplam_has' => $baslangicHas + $hareketHas + $duzeltmeHas,
            ];
        }

        // Tarih "Y-m-d H:i:s" olabileceğinden [ay başı, sonraki ay başı) aralığı.
        $bas = sprintf('%04d-%02d-01', $yil, $ay);
        $sonrakiAy = date('Y-m-01', strtotime($bas . ' +1 month'));

        $oncekiHas = (float) $this->hareketler(null, $bas)->sum('mevcut_has');
        $satirlar = $this->hareketler($bas, $sonrakiAy);
        $hareketHas = (float) $satirlar->sum('mevcut_has');
        $devirHas = $baslangicHas + $oncekiHas + StokDuzeltme::oncekilerToplami($yil, $ay);

        $duzeltme = StokDuzeltme::ayin($yil, $ay);
        $duzeltmeHas = (float) ($duzeltme?->has_gram ?? 0);

        return [
            'satirlar' => $satirlar,
            'baslangic_has' => $devirHas,
            'hareket_has' => $hareketHas,
            'duzeltme_has' => $duzeltmeHas,
            'duzeltme' => $duzeltme,
            'toplam_has' => $devirHas + $hareketHas + $duzeltmeHas,
        ];
    }

    /** Ayar bazında hareketler; [$bas, $son) tarih aralığı (null = sınırsız). */
    private function hareketler(?string $bas, ?string $son)
    {
        $kalemler = InvoiceKalem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_kalemler.invoice_id')
            ->where('invoices.iptal', false)
            ->where('invoices.stok_haric', false)
            ->when($bas, fn ($q) => $q->where('invoices.tarih', '>=', $bas))
            ->when($son, fn ($q) => $q->where('invoices.tarih', '<', $son))
            ->selectRaw('invoice_kalemler.ayar, invoices.direction,
                SUM(invoice_kalemler.gram) as gram, SUM(invoice_kalemler.has_gram) as has_gram')
            ->groupBy('invoice_kalemler.ayar', 'invoices.direction')
            ->get();

        $satis = $kalemler->where('direction', 'satis')->keyBy('ayar');
        $gelen = $kalemler->where('direction', 'gelen')->keyBy('ayar');

        $iade = GiderPusulasi::where('iptal', false)
            ->when($bas, fn ($q) => $q->where('tarih', '>=', $bas))
            ->when($son, fn ($q) => $q->where('tarih', '<', $son))
            ->selectRaw('ayar, SUM(gram) as gram, SUM(has_gram) as has_gram')
            ->groupBy('ayar')
            ->get()->keyBy('ayar');

        $ayarlar = collect($satis->keys())
            ->merge($gelen->keys())->merge($iade->keys())
            ->filter(fn ($a) => $a !== null && $a !== '')
            ->unique()->sortDesc()->values();

        return $ayarlar->map(function ($ayar) use ($satis, $gelen, $iade) {
            $g = fn ($kaynak) => (float) ($kaynak[$ayar]->gram ?? 0);
            $h = fn ($kaynak) => (float) ($kaynak[$ayar]->has_gram ?? 0);

            return [
                'ayar' => $ayar,
                'gelen' => $g($gelen),
                'iade' => $g($iade),
                'satis' => $g($satis),
                'mevcut' => $g($gelen) + $g($iade) - $g($satis),
                'mevcut_has' => $h($gelen) + $h($iade) - $h($satis),
            ];
        });
    }
}
