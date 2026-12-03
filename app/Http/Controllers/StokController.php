<?php

namespace App\Http\Controllers;

use App\Models\StokBaslangic;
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
}
