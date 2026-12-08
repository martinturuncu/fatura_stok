<?php

namespace App\Http\Controllers;

use App\Models\StokBaslangic;
use App\Models\StokDuzeltme;
use App\Services\StokDurumu;
use Illuminate\Http\Request;

class StokController extends Controller
{
    /** Stok durumu: hareketler ayar bazında, başlangıç tek has değeri. */
    public function show(StokDurumu $stokDurumu)
    {
        return view('stok', ['durum' => $stokDurumu->hesapla()]);
    }

    /** Başlangıç stoğunu tek bir has (g) değeri olarak kaydeder. */
    public function kaydet(Request $request)
    {
        $veri = $request->validate([
            'has' => ['required', 'numeric', 'min:0'],
        ]);

        StokBaslangic::ayarla((float) $veri['has']);

        return redirect()->route('stok.show')->with('basari', 'Başlangıç stoğu kaydedildi.');
    }

    /** Ayın has düzeltmesini (+ / −) kaydeder; 0 ve açıklamasız gelirse siler. */
    public function duzeltme(Request $request, int $yil, int $ay)
    {
        abort_unless($ay >= 1 && $ay <= 12, 404);

        // "5,25" / "-3,1" gibi virgüllü girişleri kabul et
        $hamHas = str_replace([' ', ','], ['', '.'], (string) $request->input('has', ''));
        $request->merge(['has' => $hamHas === '' ? null : $hamHas]);

        $veri = $request->validate([
            'has' => ['nullable', 'numeric', 'between:-1000000,1000000'],
            'aciklama' => ['nullable', 'string', 'max:255'],
        ], [], ['has' => 'has düzeltme']);

        $has = round((float) ($veri['has'] ?? 0), 4);
        $aciklama = trim((string) ($veri['aciklama'] ?? '')) ?: null;

        if ($has == 0.0 && $aciklama === null) {
            StokDuzeltme::query()->where('yil', $yil)->where('ay', $ay)->delete();
            $mesaj = 'Has düzeltmesi kaldırıldı.';
        } else {
            StokDuzeltme::updateOrCreate(
                ['yil' => $yil, 'ay' => $ay],
                ['has_gram' => $has, 'aciklama' => $aciklama]
            );
            $mesaj = 'Has düzeltmesi kaydedildi.';
        }

        return redirect()->to(route('ay.show', ['yil' => $yil, 'ay' => $ay]) . '#eldeki-stok')
            ->with('basari', $mesaj);
    }
}
