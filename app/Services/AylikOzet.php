<?php

namespace App\Services;

use App\Models\GiderPusulasi;
use App\Models\Invoice;

/**
 * Bir ayın tüm bölümlerini ve toplamlarını hesaplar
 * (Excel'deki ay sayfasının birebir karşılığı).
 *
 * Ayar bazlı dökümler fatura kalemlerinden hesaplanır; tek faturada birden
 * çok ayar varsa fatura düzeyindeki işçilik/KDV/total, kalemlerin altın
 * tutarı oranında ayarlara paylaştırılır.
 */
class AylikOzet
{
    public function hesapla(int $yil, int $ay): array
    {
        // Tarih sütunu "Y-m-d H:i:s" biçiminde saklandığından ay sonu dahil
        // olacak şekilde [ay başı, sonraki ay başı) aralığı kullanılır.
        $bas = sprintf('%04d-%02d-01', $yil, $ay);
        $sonrakiAy = date('Y-m-01', strtotime($bas . ' +1 month'));

        $satislar = Invoice::with('kalemler')
            ->where('direction', 'satis')
            ->where('tarih', '>=', $bas)->where('tarih', '<', $sonrakiAy)
            ->orderBy('tarih')->orderBy('fatura_no')
            ->get();

        $gelenler = Invoice::with('kalemler')
            ->where('direction', 'gelen')
            ->where('tarih', '>=', $bas)->where('tarih', '<', $sonrakiAy)
            ->orderBy('tarih')->orderBy('fatura_no')
            ->get();

        $pusulalar = GiderPusulasi::where('tarih', '>=', $bas)->where('tarih', '<', $sonrakiAy)
            ->orderBy('tarih')->orderBy('pusula_no')
            ->get();

        $satisAktif = $satislar->where('iptal', false);
        $pusulaAktif = $pusulalar->where('iptal', false);
        $gelenAktif = $gelenler->where('iptal', false);

        // Satışları ayar bazında kalemlerden topla
        $satisAyar = $this->ayarBazindaTopla($satisAktif);

        $ayarDokum = collect($satisAyar)->map(fn ($t, $ayar) => [
            'ayar' => $ayar,
            'gram' => $t['gram'],
            'milyem' => $t['milyem'],
            'has' => $t['has'],
        ])->sortKeysDesc()->values();

        // Pusulaları ayar bazında topla
        $pusulaAyar = [];
        foreach ($pusulaAktif as $p) {
            $ayar = $p->ayar ?? 0;
            $pusulaAyar[$ayar] ??= ['gram' => 0, 'has' => 0, 'altin' => 0, 'iscilik' => 0, 'kdv' => 0, 'total' => 0];
            $pusulaAyar[$ayar]['gram'] += $p->gram;
            $pusulaAyar[$ayar]['has'] += $p->has_gram;
            $pusulaAyar[$ayar]['altin'] += $p->altin_tutar;
            $pusulaAyar[$ayar]['iscilik'] += $p->iscilik_tutar;
            $pusulaAyar[$ayar]['kdv'] += $p->kdv_tutar;
            $pusulaAyar[$ayar]['total'] += $p->total;
        }

        // Düşülecek stok: ayar bazında satış - iade = kalan
        $bos = ['gram' => 0, 'has' => 0, 'altin' => 0, 'iscilik' => 0, 'kdv' => 0, 'total' => 0];
        $ayarlar = collect(array_keys($satisAyar))->merge(array_keys($pusulaAyar))->unique()->sortDesc()->values();
        $stok = $ayarlar->map(function ($ayar) use ($satisAyar, $pusulaAyar, $bos) {
            $satis = array_intersect_key($satisAyar[$ayar] ?? $bos, $bos) + $bos;
            $iade = $pusulaAyar[$ayar] ?? $bos;

            return [
                'ayar' => $ayar,
                'satis' => $satis,
                'iade' => $iade,
                'kalan' => array_combine(
                    array_keys($bos),
                    array_map(fn ($k) => $satis[$k] - $iade[$k], array_keys($bos))
                ),
            ];
        });

        // Para toplamları tüm kayıtları, gram/has toplamları yalnızca stoğu
        // etkileyen kayıtları içerir (fason işçilik gram/has'a katılmaz).
        $toplam = fn ($grup) => [
            'gram' => $grup->where('stok_haric', false)->sum('gram'),
            'has' => $grup->where('stok_haric', false)->sum('has_gram'),
            'altin' => $grup->sum('altin_tutar'),
            'iscilik' => $grup->sum('iscilik_tutar'),
            'kdv' => $grup->sum('kdv_tutar'),
            'total' => $grup->sum('total'),
        ];

        return [
            'yil' => $yil,
            'ay' => $ay,
            'satislar' => $satislar,
            'gelenler' => $gelenler,
            'pusulalar' => $pusulalar,
            'satisToplam' => $toplam($satisAktif),
            'pusulaToplam' => $toplam($pusulaAktif),
            'gelenToplam' => $toplam($gelenAktif),
            'ayarDokum' => $ayarDokum,
            'toplamHas' => $satisAktif->where('stok_haric', false)->sum('has_gram'),
            'stok' => $stok,
        ];
    }

    /**
     * Faturaları kalemleri üzerinden ayar bazında toplar.
     * İşçilik/KDV/total, kalemlerin altın tutarı oranında paylaştırılır.
     *
     * @return array<int, array{gram: float, has: float, altin: float, iscilik: float, kdv: float, total: float, milyem: ?float}>
     */
    private function ayarBazindaTopla($faturalar): array
    {
        $sonuc = [];

        foreach ($faturalar as $f) {
            // Stok harici faturalar (fason işçilik) has/stok dökümüne girmez
            if ($f->stok_haric) {
                continue;
            }

            $kalemler = $f->kalemler;

            // Kalem kaydı olmayan (eski) fatura: fatura alanlarını tek kalem say
            if ($kalemler->isEmpty()) {
                $paylar = [[
                    'ayar' => $f->ayar ?? 0, 'gram' => $f->gram, 'has' => $f->has_gram,
                    'altin' => $f->altin_tutar, 'milyem' => $f->milyem, 'oran' => 1.0,
                ]];
            } else {
                $altinToplam = $kalemler->sum('altin_tutar');
                $paylar = $kalemler->map(fn ($k) => [
                    'ayar' => $k->ayar ?? 0, 'gram' => $k->gram, 'has' => $k->has_gram,
                    'altin' => $k->altin_tutar, 'milyem' => $k->milyem,
                    'oran' => $altinToplam > 0 ? $k->altin_tutar / $altinToplam : 1 / $kalemler->count(),
                ])->all();
            }

            foreach ($paylar as $pay) {
                // Altın içermeyen pay (ayarsız, gramsız, tutarsız) stok dökümüne girmez
                if (! $pay['ayar'] && ! $pay['gram'] && ! $pay['altin']) {
                    continue;
                }
                $ayar = $pay['ayar'];
                $sonuc[$ayar] ??= ['gram' => 0, 'has' => 0, 'altin' => 0, 'iscilik' => 0, 'kdv' => 0, 'total' => 0, 'milyem' => $pay['milyem']];
                $sonuc[$ayar]['gram'] += $pay['gram'];
                $sonuc[$ayar]['has'] += $pay['has'];
                $sonuc[$ayar]['altin'] += $pay['altin'];
                $sonuc[$ayar]['iscilik'] += $f->iscilik_tutar * $pay['oran'];
                $sonuc[$ayar]['kdv'] += $f->kdv_tutar * $pay['oran'];
                $sonuc[$ayar]['total'] += $f->total * $pay['oran'];
            }
        }

        return $sonuc;
    }
}
