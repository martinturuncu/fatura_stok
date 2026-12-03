<?php

namespace App\Http\Controllers;

use App\Models\GiderPusulasi;
use App\Models\Invoice;

class YilController extends Controller
{
    public function show(int $yil)
    {
        abort_unless($yil >= 2000 && $yil <= 2100, 404);

        // 31 Aralık dahil olsun diye [yıl başı, sonraki yıl başı) aralığı
        $bas = $yil . '-01-01';
        $sonrakiYil = ($yil + 1) . '-01-01';

        $faturalar = Invoice::where('tarih', '>=', $bas)->where('tarih', '<', $sonrakiYil)
            ->where('iptal', false)->get();
        $pusulalar = GiderPusulasi::where('tarih', '>=', $bas)->where('tarih', '<', $sonrakiYil)
            ->where('iptal', false)->get();

        // Gram/has yalnızca stoğu etkileyen kayıtlardan (fason işçilik hariç)
        $topla = fn ($grup) => [
            'adet' => $grup->count(),
            'gram' => $grup->where('stok_haric', false)->sum('gram'),
            'has' => $grup->where('stok_haric', false)->sum('has_gram'),
            'total' => $grup->sum('total'),
        ];

        $aylar = collect(range(1, 12))->map(function ($ay) use ($faturalar, $pusulalar, $topla) {
            $satis = $topla($faturalar->filter(fn ($f) => $f->direction === 'satis' && $f->tarih->month === $ay));
            $iade = $topla($pusulalar->filter(fn ($p) => $p->tarih->month === $ay));
            $gelen = $topla($faturalar->filter(fn ($f) => $f->direction === 'gelen' && $f->tarih->month === $ay));

            return [
                'ay' => $ay,
                'satis' => $satis,
                'iade' => $iade,
                'gelen' => $gelen,
                'kalan' => [
                    'gram' => $satis['gram'] - $iade['gram'],
                    'has' => $satis['has'] - $iade['has'],
                    'total' => $satis['total'] - $iade['total'],
                ],
            ];
        });

        return view('yil', [
            'yil' => $yil,
            'aylar' => $aylar,
            'satisYil' => $topla($faturalar->where('direction', 'satis')),
            'iadeYil' => $topla($pusulalar),
            'gelenYil' => $topla($faturalar->where('direction', 'gelen')),
        ]);
    }
}
