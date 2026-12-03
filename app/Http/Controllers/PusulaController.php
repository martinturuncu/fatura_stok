<?php

namespace App\Http\Controllers;

use App\Models\GiderPusulasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PusulaController extends Controller
{
    public function create()
    {
        return view('pusula.form', ['pusula' => null]);
    }

    public function store(Request $request)
    {
        $pusula = GiderPusulasi::create($this->validated($request));

        return $this->ayaDon($pusula)->with('basari', 'Gider pusulası kaydedildi.');
    }

    public function edit(GiderPusulasi $pusula)
    {
        return view('pusula.form', ['pusula' => $pusula]);
    }

    public function update(Request $request, GiderPusulasi $pusula)
    {
        $pusula->update($this->validated($request));

        return $this->ayaDon($pusula)->with('basari', 'Gider pusulası güncellendi.');
    }

    public function destroy(GiderPusulasi $pusula)
    {
        if ($pusula->pdf_path && Storage::exists($pusula->pdf_path)) {
            Storage::delete($pusula->pdf_path);
        }
        $pusula->delete();

        return $this->ayaDon($pusula)->with('basari', 'Gider pusulası silindi.');
    }

    public function pdf(GiderPusulasi $pusula)
    {
        abort_unless($pusula->pdf_path && Storage::exists($pusula->pdf_path), 404);

        return response()->file(Storage::path($pusula->pdf_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pusula_' . ($pusula->pusula_no ?? $pusula->id) . '.pdf"',
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'tarih' => ['required', 'date'],
            'pusula_no' => ['nullable', 'string', 'max:40'],
            'ayar' => ['nullable', 'integer', 'between:1,24'],
            'gram' => ['nullable', 'numeric', 'min:0'],
            'milyem' => ['nullable', 'numeric', 'between:0,1000'],
            'altin_tutar' => ['nullable', 'numeric', 'min:0'],
            'iscilik_tutar' => ['nullable', 'numeric', 'min:0'],
            'kdv_tutar' => ['nullable', 'numeric', 'min:0'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'cinsi' => ['nullable', 'string', 'max:60'],
            'fatura_tarihi' => ['nullable', 'date'],
            'fatura_no' => ['nullable', 'string', 'max:40'],
            'iptal' => ['nullable', 'boolean'],
        ], [], ['tarih' => 'tarih']) + ['iptal' => $request->boolean('iptal')];
    }

    private function ayaDon(GiderPusulasi $pusula)
    {
        return redirect()->route('ay.show', [
            'yil' => $pusula->tarih->year,
            'ay' => $pusula->tarih->month,
        ]);
    }
}
