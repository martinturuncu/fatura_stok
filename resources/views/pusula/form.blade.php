@extends('layouts.app')

@php($duzenleme = $pusula !== null)
@section('baslik', ($duzenleme ? 'Gider Pusulası Düzenle' : 'Gider Pusulası Ekle') . ' — Fatura Takip')

@section('icerik')
    <section class="bolum dar">
        <h2>{{ $duzenleme ? 'Gider Pusulası Düzenle' : 'Gider Pusulası Ekle' }}</h2>

        <form method="post"
              action="{{ $duzenleme ? route('pusula.update', $pusula) : route('pusula.store') }}"
              class="form" data-hesap>
            @csrf
            @if ($duzenleme) @method('PUT') @endif

            <div class="form-izgara">
                <label>Tarih
                    <input type="date" name="tarih" required
                           value="{{ old('tarih', $pusula?->tarih?->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                </label>

                <label>Pusula No
                    <input type="text" name="pusula_no" value="{{ old('pusula_no', $pusula->pusula_no ?? '') }}">
                </label>

                <label>Ayar
                    <select name="ayar" id="ayar">
                        <option value="">—</option>
                        @foreach (array_keys(config('kuyum.milyem')) as $ayar)
                            <option value="{{ $ayar }}" @selected((int) old('ayar', $pusula->ayar ?? 14) === $ayar)>{{ $ayar }}</option>
                        @endforeach
                    </select>
                </label>

                <label>Gram
                    <input type="number" step="0.001" min="0" name="gram" id="gram" value="{{ old('gram', $pusula->gram ?? '') }}">
                </label>

                <label>Milyem
                    <input type="number" step="0.0001" min="0" max="1" name="milyem" id="milyem" value="{{ old('milyem', $pusula->milyem ?? config('kuyum.milyem.14')) }}">
                </label>

                <label>Has (otomatik)
                    <input type="text" id="has-goster" value="{{ $pusula ? sayi($pusula->has_gram) : '' }}" readonly tabindex="-1">
                </label>

                <label>Altın Tutar (TL)
                    <input type="number" step="0.01" min="0" name="altin_tutar" id="altin" value="{{ old('altin_tutar', $pusula->altin_tutar ?? '') }}">
                </label>

                <label>İşçilik (TL)
                    <input type="number" step="0.01" min="0" name="iscilik_tutar" id="iscilik" value="{{ old('iscilik_tutar', $pusula->iscilik_tutar ?? '') }}">
                </label>

                <label>KDV (TL)
                    <input type="number" step="0.01" min="0" name="kdv_tutar" id="kdv" value="{{ old('kdv_tutar', $pusula->kdv_tutar ?? '') }}">
                </label>

                <label>TOTAL (TL)
                    <input type="number" step="0.01" min="0" name="total" id="total" value="{{ old('total', $pusula->total ?? '') }}">
                </label>

                <label>Cinsi
                    <input type="text" name="cinsi" list="pusula-cinsleri" value="{{ old('cinsi', $pusula->cinsi ?? 'İADE') }}">
                    <datalist id="pusula-cinsleri">
                        @foreach (config('kuyum.pusula_cinsleri') as $cins)
                            <option value="{{ $cins }}">
                        @endforeach
                    </datalist>
                </label>

                <label>İade Edilen Fatura No
                    <input type="text" name="fatura_no" id="iade-fatura-no" value="{{ old('fatura_no', $pusula->fatura_no ?? '') }}"
                           placeholder="KRH2026...">
                    <small>Kayıtlı bir satış faturası girilirse tarihi otomatik dolar.</small>
                </label>

                <label>İade Edilen Fatura Tarihi
                    <input type="date" name="fatura_tarihi" id="iade-fatura-tarihi"
                           value="{{ old('fatura_tarihi', $pusula?->fatura_tarihi?->format('Y-m-d') ?? '') }}">
                </label>

                <label class="satir-ici">
                    <input type="checkbox" name="iptal" value="1" @checked(old('iptal', $pusula->iptal ?? false))>
                    İptal edildi (toplamlara katılmaz)
                </label>
            </div>

            <div class="form-alt">
                <button type="submit" class="btn btn-birincil">{{ $duzenleme ? 'Güncelle' : 'Kaydet' }}</button>
                <a class="btn" href="{{ url()->previous() }}">Vazgeç</a>
            </div>
        </form>
    </section>
@endsection
