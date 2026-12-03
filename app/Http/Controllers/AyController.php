<?php

namespace App\Http\Controllers;

use App\Services\AyExcelExport;
use App\Services\AylikOzet;
use App\Services\StokDurumu;

class AyController extends Controller
{
    public function show(int $yil, int $ay, AylikOzet $ozet, StokDurumu $stokDurumu)
    {
        abort_unless($ay >= 1 && $ay <= 12 && $yil >= 2000 && $yil <= 2100, 404);

        return view('ay', $ozet->hesapla($yil, $ay) + ['eldekiStok' => $stokDurumu->hesapla($yil, $ay)]);
    }

    public function excel(int $yil, int $ay, AyExcelExport $export)
    {
        abort_unless($ay >= 1 && $ay <= 12 && $yil >= 2000 && $yil <= 2100, 404);

        $dosya = $export->olustur($yil, $ay);

        return response()->download($dosya, ay_adi($ay) . '_' . $yil . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
