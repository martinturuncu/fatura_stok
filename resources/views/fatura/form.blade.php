@extends('layouts.app')

@section('baslik', ($invoice !== null ? 'Fatura Düzenle' : 'Fatura Ekle') . ' — Fatura Takip')

@section('icerik')
    @php
        $duzenleme = $invoice !== null;
        $kalemler = old('kalemler',
            $duzenleme && $invoice->kalemler->isNotEmpty()
                ? $invoice->kalemler->map(fn ($k) => [
                    'ayar' => $k->ayar, 'gram' => $k->gram,
                    'milyem' => $k->milyem, 'altin_tutar' => $k->altin_tutar,
                ])->all()
                : [['ayar' => 14, 'gram' => '', 'milyem' => config('kuyum.milyem.14'), 'altin_tutar' => '']]
        );
    @endphp

    <section class="bolum dar">
        <h2>{{ $duzenleme ? 'Fatura Düzenle: ' . $invoice->fatura_no : ($direction === 'gelen' ? 'Gelen Fatura Ekle' : 'Satış Faturası Ekle') }}</h2>

        <form method="post"
              action="{{ $duzenleme ? route('fatura.update', $invoice) : route('fatura.store') }}"
              class="form" data-hesap>
            @csrf
            @if ($duzenleme) @method('PUT') @endif
            <input type="hidden" name="direction" value="{{ old('direction', $invoice->direction ?? $direction) }}">

            <div class="form-izgara">
                <label>Fatura Cinsi
                    <select name="fatura_cinsi" required>
                        @foreach (config('kuyum.fatura_cinsleri') as $cins)
                            <option value="{{ $cins }}" @selected(old('fatura_cinsi', $invoice->fatura_cinsi ?? 'E-ARŞİV') === $cins)>{{ $cins }}</option>
                        @endforeach
                    </select>
                </label>

                <label>Fatura Tipi
                    <select name="fatura_tipi">
                        <option value="">—</option>
                        @foreach (config('kuyum.fatura_tipleri') as $tip)
                            <option value="{{ $tip }}" @selected(old('fatura_tipi', $invoice->fatura_tipi ?? 'ÖZEL MATRAH') === $tip)>{{ $tip }}</option>
                        @endforeach
                    </select>
                </label>

                <label>Tarih
                    <input type="date" name="tarih" required
                           value="{{ old('tarih', $invoice?->tarih?->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                </label>

                <label>Fatura No
                    <input type="text" name="fatura_no" required value="{{ old('fatura_no', $invoice->fatura_no ?? '') }}">
                </label>
            </div>

            <h3>Altın Kalemleri</h3>
            <div class="tablo-kaydir">
                <table class="mini-tablo" id="kalem-tablo">
                    <thead>
                    <tr>
                        <th>AYAR</th><th>GRAM</th><th>MİLYEM</th><th>HAS</th><th>ALTIN TUTAR (TL)</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($kalemler as $i => $kalem)
                        <tr class="kalem-satir">
                            <td>
                                <select name="kalemler[{{ $i }}][ayar]" class="kalem-ayar">
                                    <option value="">—</option>
                                    @foreach (array_keys(config('kuyum.milyem')) as $ayar)
                                        <option value="{{ $ayar }}" @selected((int) ($kalem['ayar'] ?? 0) === $ayar)>{{ $ayar }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" step="0.001" min="0" name="kalemler[{{ $i }}][gram]" class="kalem-gram" value="{{ $kalem['gram'] }}"></td>
                            <td><input type="number" step="0.0001" min="0" max="1" name="kalemler[{{ $i }}][milyem]" class="kalem-milyem" value="{{ $kalem['milyem'] }}"></td>
                            <td class="s kalem-has"></td>
                            <td><input type="number" step="0.01" min="0" name="kalemler[{{ $i }}][altin_tutar]" class="kalem-altin" value="{{ $kalem['altin_tutar'] }}"></td>
                            <td><button type="button" class="kalem-sil" title="Kalemi sil">🗑️</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p><button type="button" class="btn btn-kucuk" id="kalem-ekle">+ Kalem Ekle (farklı ayar)</button></p>

            <div class="form-izgara">
                <label>İşçilik Tutar (TL)
                    <input type="number" step="0.01" min="0" name="iscilik_tutar" id="iscilik" value="{{ old('iscilik_tutar', $invoice->iscilik_tutar ?? '') }}">
                </label>

                <label>KDV Tutar (TL)
                    <input type="number" step="0.01" min="0" name="kdv_tutar" id="kdv" value="{{ old('kdv_tutar', $invoice->kdv_tutar ?? '') }}">
                </label>

                <label>TOTAL (TL)
                    <input type="number" step="0.01" min="0" name="total" id="total" value="{{ old('total', $invoice->total ?? '') }}">
                </label>

                @if (old('direction', $invoice->direction ?? $direction) === 'gelen')
                    <label>Firma
                        <input type="text" name="firma" value="{{ old('firma', $invoice->firma ?? '') }}">
                    </label>
                @else
                    <label>Satış Yeri
                        <input type="text" name="satis_yeri" list="satis-yerleri" value="{{ old('satis_yeri', $invoice->satis_yeri ?? '') }}">
                        <datalist id="satis-yerleri">
                            @foreach (config('kuyum.satis_yerleri') as $yer)
                                <option value="{{ $yer }}">
                            @endforeach
                        </datalist>
                    </label>

                    <label>Alıcı (opsiyonel)
                        <input type="text" name="alici" value="{{ old('alici', $invoice->alici ?? '') }}">
                    </label>
                @endif

                <label class="satir-ici">
                    <input type="checkbox" name="iptal" value="1" @checked(old('iptal', $invoice->iptal ?? false))>
                    İptal edildi (toplamlara katılmaz)
                </label>

                <label class="satir-ici">
                    <input type="checkbox" name="stok_haric" value="1" @checked(old('stok_haric', $invoice->stok_haric ?? false))>
                    Stok harici (sadece işçilik; gram stok hesaplarına katılmaz)
                </label>
            </div>

            <div class="form-alt">
                <button type="submit" class="btn btn-birincil">{{ $duzenleme ? 'Güncelle' : 'Kaydet' }}</button>
                <a class="btn" href="{{ url()->previous() }}">Vazgeç</a>
            </div>
        </form>
    </section>
@endsection
