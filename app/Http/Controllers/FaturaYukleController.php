<?php

namespace App\Http\Controllers;

use App\Models\GiderPusulasi;
use App\Models\Invoice;
use App\Services\FaturaPdfParser;
use App\Services\PusulaPdfParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FaturaYukleController extends Controller
{
    public function form()
    {
        return view('yukle.form');
    }

    /** Yüklenen PDF'leri parse edip düzenlenebilir önizleme tablosu gösterir. */
    public function upload(Request $request, FaturaPdfParser $parser, PusulaPdfParser $pusulaParser)
    {
        $request->validate([
            'yon' => ['required', Rule::in(['satis', 'gelen', 'pusula'])],
            'pdfler' => ['required', 'array', 'min:1'],
            // Gider pusulası için Excel listesi de kabul edilir
            'pdfler.*' => ['file', $request->input('yon') === 'pusula' ? 'mimes:pdf,xlsx' : 'mimes:pdf', 'max:51200'],
        ], [
            'pdfler.*.mimes' => 'Yalnızca PDF (gider pusulasında ayrıca Excel .xlsx) yüklenebilir.',
        ], ['pdfler' => 'dosyalar']);

        $this->eskiTmpDosyalariniTemizle();

        $yon = $request->input('yon');
        $rows = $this->satirlar($request->file('pdfler'), $yon, $parser, $pusulaParser);

        return $this->onizlemeView($yon, $rows);
    }

    /**
     * Parça parça yükleme: sunucu tek istekte en fazla 20 dosya kabul ediyor (max_file_uploads,
     * paylaşımlı hostingte değiştirilemiyor). Tarayıcı dosyaları 20'şerli gruplar halinde buraya
     * gönderir; okunan satırlar önbellekte birikir, sonunda onizleme() hepsini tek tabloda gösterir.
     */
    public function parca(Request $request, FaturaPdfParser $parser, PusulaPdfParser $pusulaParser)
    {
        $request->validate([
            'yukleme_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
            'yon' => ['required', Rule::in(['satis', 'gelen', 'pusula'])],
            'pdfler' => ['required', 'array', 'min:1'],
            'pdfler.*' => ['file', $request->input('yon') === 'pusula' ? 'mimes:pdf,xlsx' : 'mimes:pdf', 'max:51200'],
        ], [
            'pdfler.*.mimes' => 'Yalnızca PDF (gider pusulasında ayrıca Excel .xlsx) yüklenebilir.',
        ], ['pdfler' => 'dosyalar']);

        $this->eskiTmpDosyalariniTemizle();

        $yon = $request->input('yon');
        $anahtar = 'fatura_yukleme:' . $request->input('yukleme_id');
        $yeni = $this->satirlar($request->file('pdfler'), $yon, $parser, $pusulaParser);

        $kayit = Cache::get($anahtar, ['yon' => $yon, 'rows' => []]);
        $kayit['yon'] = $yon;
        $kayit['rows'] = array_merge($kayit['rows'], $yeni);
        Cache::put($anahtar, $kayit, now()->addDay());

        return response()->json(['ok' => true, 'toplam' => count($kayit['rows'])]);
    }

    /** Parça parça yüklenen dosyaların toplu önizlemesi. */
    public function onizleme(string $id)
    {
        $kayit = Cache::get('fatura_yukleme:' . $id);

        if (! $kayit) {
            return redirect()->route('fatura.yukle')
                ->with('hatalar', ['Yükleme bulunamadı ya da süresi doldu, dosyaları tekrar yükleyin.']);
        }

        return $this->onizlemeView($kayit['yon'], $kayit['rows']);
    }

    private function onizlemeView(string $yon, array $rows)
    {
        return $yon === 'pusula'
            ? view('yukle.onizleme_pusula', ['rows' => $rows])
            : view('yukle.onizleme', ['rows' => $rows, 'yon' => $yon]);
    }

    /** Dosyaları okuyup önizleme satırlarını üretir (fatura ya da pusula). */
    private function satirlar(array $files, string $yon, FaturaPdfParser $parser, PusulaPdfParser $pusulaParser): array
    {
        if ($yon === 'pusula') {
            return $this->pusulaSatirlari($files, $pusulaParser);
        }

        $rows = [];

        foreach ($files as $file) {
            $tmpPath = $file->store('faturalar/tmp');

            try {
                $sonuc = $parser->parseFile(Storage::path($tmpPath), $yon);
            } catch (\Throwable $e) {
                $sonuc = [
                    'data' => ['direction' => $yon],
                    'warnings' => ['PDF okunamadı: ' . $e->getMessage()],
                ];
            }

            $data = $sonuc['data'];
            $mukerrer = isset($data['fatura_no'], $data['fatura_cinsi']) && Invoice::query()
                ->where('direction', $yon)
                ->where('fatura_cinsi', $data['fatura_cinsi'])
                ->where('fatura_no', $data['fatura_no'])
                ->when($data['tarih'] ?? null, fn ($q, $tarih) => $q->whereDate('tarih', $tarih))
                ->exists();

            $rows[] = [
                'dosya' => $file->getClientOriginalName(),
                'tmp_path' => $tmpPath,
                'data' => $data,
                'warnings' => $sonuc['warnings'],
                'mukerrer' => $mukerrer,
            ];
        }

        return $rows;
    }

    /** Önizlemede onaylanan satırları kaydeder. */
    public function kaydet(Request $request)
    {
        $rows = $request->input('rows', []);
        $kaydedilen = [];
        $hatalar = $this->eksikSatirKontrolu($request, $rows);
        $ilkTarih = null;

        foreach ($rows as $i => $row) {
            $tmpPath = $row['tmp_path'] ?? '';
            $gecerliTmp = (bool) preg_match('#^faturalar/tmp/[A-Za-z0-9._-]+\.pdf$#', $tmpPath);

            if (empty($row['kaydet'])) {
                if ($gecerliTmp) {
                    Storage::delete($tmpPath);
                }
                continue;
            }

            $validator = Validator::make($row, [
                'direction' => ['required', Rule::in(['satis', 'gelen'])],
                'fatura_cinsi' => ['required', 'string', 'max:20'],
                'fatura_tipi' => ['nullable', 'string', 'max:30'],
                'tarih' => ['required', 'date'],
                'fatura_no' => [
                    'required', 'string', 'max:40',
                    Rule::unique('invoices')->where(fn ($q) => $q
                        ->where('direction', $row['direction'] ?? '')
                        ->where('fatura_cinsi', $row['fatura_cinsi'] ?? '')
                        ->whereDate('tarih', (string) ($row['tarih'] ?? ''))
                    ),
                ],
                'kalemler' => ['nullable', 'array'],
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
                'stok_haric' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                $hatalar[] = ($row['dosya'] ?? 'Satır ' . ($i + 1)) . ': ' . implode(' ', $validator->errors()->all());
                if ($gecerliTmp) {
                    Storage::delete($tmpPath);
                }
                continue;
            }

            $data = $validator->validated();

            // PDF'i kalıcı yerine taşı
            $pdfPath = null;
            if ($gecerliTmp && Storage::exists($tmpPath)) {
                $ayKlasor = date('Y-m', strtotime($data['tarih']));
                $dosyaAdi = Str::slug($data['fatura_no'], '_') ?: 'fatura';
                $pdfPath = 'faturalar/' . $ayKlasor . '/' . $dosyaAdi . '.pdf';
                $sayac = 1;
                while (Storage::exists($pdfPath)) {
                    $pdfPath = 'faturalar/' . $ayKlasor . '/' . $dosyaAdi . '_' . $sayac++ . '.pdf';
                }
                Storage::move($tmpPath, $pdfPath);
            }

            $kalemler = $data['kalemler'] ?? [];
            unset($data['kalemler']);

            try {
                $invoice = Invoice::create($data + ['source' => 'pdf', 'pdf_path' => $pdfPath, 'iptal' => false]);
                $invoice->kalemleriKaydet($kalemler);
            } catch (\Throwable $e) {
                $hatalar[] = ($row['dosya'] ?? 'Satır ' . ($i + 1)) . ' kaydedilemedi: ' . $e->getMessage();
                continue;
            }
            $kaydedilen[] = $invoice->fatura_no;
            $ilkTarih ??= $invoice->tarih;
        }

        $mesaj = count($kaydedilen) . ' fatura kaydedildi.';
        if ($kaydedilen) {
            $mesaj .= ' (' . implode(', ', $kaydedilen) . ')';
        }

        $hedef = $ilkTarih
            ? redirect()->route('ay.show', ['yil' => $ilkTarih->year, 'ay' => $ilkTarih->month])
            : redirect()->route('fatura.yukle');

        return $hedef->with('basari', $mesaj)->with('hatalar', $hatalar);
    }

    /** Gider pusulası PDF'lerini / Excel listelerini okuyup önizleme satırlarını üretir. */
    private function pusulaSatirlari(array $files, PusulaPdfParser $parser): array
    {
        $rows = [];

        foreach ($files as $file) {
            $ad = $file->getClientOriginalName();

            // Excel listesi: her satır ayrı pusula olarak önizlemeye girer
            if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
                try {
                    $satirlar = app(\App\Services\PusulaExcelImport::class)->parse($file->getRealPath());
                    foreach ($satirlar as $satir) {
                        $rows[] = [
                            'dosya' => $ad . ' — satır ' . $satir['satir'],
                            'tmp_path' => '',
                            'data' => $satir['data'],
                            'warnings' => $satir['warnings'],
                            'mukerrer' => $this->pusulaMukerrerMi($satir['data']),
                        ];
                    }
                } catch (\Throwable $e) {
                    $rows[] = [
                        'dosya' => $ad, 'tmp_path' => '', 'data' => [],
                        'warnings' => ['Excel okunamadı: ' . $e->getMessage()], 'mukerrer' => false,
                    ];
                }
                continue;
            }

            $tmpPath = $file->store('faturalar/tmp');

            try {
                $sonuc = $parser->parseFile(Storage::path($tmpPath));
            } catch (\Throwable $e) {
                $sonuc = ['data' => [], 'warnings' => ['PDF okunamadı: ' . $e->getMessage()]];
            }

            $rows[] = [
                'dosya' => $ad,
                'tmp_path' => $tmpPath,
                'data' => $sonuc['data'],
                'warnings' => $sonuc['warnings'],
                'mukerrer' => $this->pusulaMukerrerMi($sonuc['data']),
            ];
        }

        return $rows;
    }

    private function pusulaMukerrerMi(array $data): bool
    {
        return ! empty($data['pusula_no']) && GiderPusulasi::query()
            ->where('pusula_no', $data['pusula_no'])
            ->exists();
    }

    /** Pusula önizlemesinde onaylanan satırları kaydeder. */
    public function kaydetPusula(Request $request)
    {
        $rows = $request->input('rows', []);
        $kaydedilen = 0;
        $hatalar = $this->eksikSatirKontrolu($request, $rows);
        $ilkTarih = null;

        foreach ($rows as $i => $row) {
            $tmpPath = $row['tmp_path'] ?? '';
            $gecerliTmp = (bool) preg_match('#^faturalar/tmp/[A-Za-z0-9._-]+\.pdf$#', $tmpPath);

            if (empty($row['kaydet'])) {
                if ($gecerliTmp) {
                    Storage::delete($tmpPath);
                }
                continue;
            }

            $validator = Validator::make($row, [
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
            ], [], ['tarih' => 'tarih']);

            if ($validator->fails()) {
                $hatalar[] = ($row['dosya'] ?? 'Satır ' . ($i + 1)) . ': ' . implode(' ', $validator->errors()->all());
                if ($gecerliTmp) {
                    Storage::delete($tmpPath);
                }
                continue;
            }

            $data = $validator->validated();

            $pdfPath = null;
            if ($gecerliTmp && Storage::exists($tmpPath)) {
                $ayKlasor = date('Y-m', strtotime($data['tarih']));
                $dosyaAdi = Str::slug($data['pusula_no'] ?? '', '_') ?: 'pusula';
                $pdfPath = 'pusulalar/' . $ayKlasor . '/' . $dosyaAdi . '.pdf';
                $sayac = 1;
                while (Storage::exists($pdfPath)) {
                    $pdfPath = 'pusulalar/' . $ayKlasor . '/' . $dosyaAdi . '_' . $sayac++ . '.pdf';
                }
                Storage::move($tmpPath, $pdfPath);
            }

            try {
                $pusula = GiderPusulasi::create($data + ['pdf_path' => $pdfPath]);
            } catch (\Throwable $e) {
                $hatalar[] = ($row['dosya'] ?? 'Satır ' . ($i + 1)) . ' kaydedilemedi: ' . $e->getMessage();
                continue;
            }
            $kaydedilen++;
            $ilkTarih ??= $pusula->tarih;
        }

        $hedef = $ilkTarih
            ? redirect()->route('ay.show', ['yil' => $ilkTarih->year, 'ay' => $ilkTarih->month])
            : redirect()->route('fatura.yukle');

        return $hedef->with('basari', $kaydedilen . ' gider pusulası kaydedildi.')->with('hatalar', $hatalar);
    }

    /**
     * PHP max_input_vars gibi limitler formun bir kısmını sessizce düşürürse
     * kullanıcıyı açıkça uyar (önizlemedeki satır sayısıyla karşılaştırır).
     */
    private function eksikSatirKontrolu(Request $request, array $rows): array
    {
        $beklenen = (int) $request->input('toplam_satir');
        if ($beklenen > 0 && count($rows) < $beklenen) {
            return [sprintf(
                'DİKKAT: Önizlemede %d satır vardı ama sunucuya yalnızca %d satır ulaştı! '
                . 'Sunucu limiti (max_input_vars) düşük olabilir; sunucuyu yeniden başlatın ve dosyaları tekrar yükleyin '
                . '(kayıtlı olanlar MÜKERRER olarak işaretlenip atlanır).',
                $beklenen, count($rows)
            )];
        }

        return [];
    }

    /** Önizlemede bırakılıp kaydedilmeyen 1 günden eski geçici PDF'leri siler. */
    private function eskiTmpDosyalariniTemizle(): void
    {
        foreach (Storage::files('faturalar/tmp') as $dosya) {
            if (Storage::lastModified($dosya) < now()->subDay()->getTimestamp()) {
                Storage::delete($dosya);
            }
        }
    }
}
