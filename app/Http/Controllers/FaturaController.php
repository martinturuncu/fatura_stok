<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FaturaController extends Controller
{
    public function create(Request $request)
    {
        return view('fatura.form', [
            'invoice' => null,
            'direction' => $request->query('yon', 'satis'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $kalemler = $data['kalemler'] ?? [];
        unset($data['kalemler']);

        $invoice = Invoice::create($data + ['source' => 'manuel']);
        $invoice->kalemleriKaydet($kalemler);

        return $this->ayaDon($invoice)->with('basari', 'Fatura kaydedildi: ' . $invoice->fatura_no);
    }

    public function edit(Invoice $invoice)
    {
        return view('fatura.form', [
            'invoice' => $invoice,
            'direction' => $invoice->direction,
        ]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $this->validated($request, $invoice);
        $kalemler = $data['kalemler'] ?? [];
        unset($data['kalemler']);

        $invoice->update($data);
        $invoice->kalemleriKaydet($kalemler);

        return $this->ayaDon($invoice)->with('basari', 'Fatura güncellendi: ' . $invoice->fatura_no);
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->pdf_path && Storage::exists($invoice->pdf_path)) {
            Storage::delete($invoice->pdf_path);
        }
        $invoice->delete();

        return $this->ayaDon($invoice)->with('basari', 'Fatura silindi: ' . $invoice->fatura_no);
    }

    public function pdf(Invoice $invoice)
    {
        abort_unless($invoice->pdf_path && Storage::exists($invoice->pdf_path), 404);

        return response()->file(Storage::path($invoice->pdf_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $invoice->fatura_no . '.pdf"',
        ]);
    }

    /** Pusula formu için: fatura no'dan tarih önerisi (JSON). */
    public function bilgi(Request $request)
    {
        $invoice = Invoice::where('direction', 'satis')
            ->where('fatura_no', $request->query('no', ''))
            ->orderByDesc('tarih')
            ->first();

        return response()->json($invoice ? [
            'tarih' => $invoice->tarih->format('Y-m-d'),
            'ayar' => $invoice->ayar,
            'gram' => $invoice->gram,
            'total' => $invoice->total,
        ] : null);
    }

    private function validated(Request $request, ?Invoice $invoice = null): array
    {
        return $request->validate([
            'direction' => ['required', Rule::in(['satis', 'gelen'])],
            'fatura_cinsi' => ['required', 'string', 'max:20'],
            'fatura_tipi' => ['nullable', 'string', 'max:30'],
            'tarih' => ['required', 'date'],
            'fatura_no' => [
                'required', 'string', 'max:40',
                Rule::unique('invoices')->where(fn ($q) => $q
                    ->where('direction', $request->input('direction'))
                    ->where('fatura_cinsi', $request->input('fatura_cinsi'))
                    ->whereDate('tarih', (string) $request->input('tarih'))
                )->ignore($invoice?->id),
            ],
            'kalemler' => ['required', 'array', 'min:1'],
            'kalemler.*.ayar' => ['nullable', 'integer', 'between:1,24'],
            'kalemler.*.gram' => ['nullable', 'numeric', 'min:0'],
            'kalemler.*.milyem' => ['nullable', 'numeric', 'between:0,1000'],
            'kalemler.*.altin_tutar' => ['nullable', 'numeric', 'min:0'],
            'iscilik_tutar' => ['nullable', 'numeric', 'min:0'],
            'kdv_tutar' => ['nullable', 'numeric', 'min:0'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'satis_yeri' => ['nullable', 'string', 'max:60'],
            'firma' => ['nullable', 'string', 'max:120'],
            'alici' => ['nullable', 'string', 'max:120'],
            'iptal' => ['nullable', 'boolean'],
            'stok_haric' => ['nullable', 'boolean'],
        ], [], [
            'fatura_no' => 'fatura no',
            'tarih' => 'tarih',
        ]) + [
            'iptal' => $request->boolean('iptal'),
            'stok_haric' => $request->boolean('stok_haric'),
        ];
    }

    private function ayaDon(Invoice $invoice)
    {
        return redirect()->route('ay.show', [
            'yil' => $invoice->tarih->year,
            'ay' => $invoice->tarih->month,
        ]);
    }
}
