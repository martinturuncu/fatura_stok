@extends('layouts.app')

@section('baslik', 'Pusula Önizleme — Fatura Takip')

@section('icerik')
    <section class="bolum">
        <h2>Okunan Gider Pusulaları — Kontrol Edin</h2>
        <p class="aciklama">Alanları kontrol edin, boş kalanları elle doldurun. "Kaydet" işaretli satırlar kaydedilir.</p>

        <form method="post" action="{{ route('pusula.yukle.kaydet') }}">
            @csrf
            <input type="hidden" name="toplam_satir" value="{{ count($rows) }}">

            @foreach ($rows as $i => $row)
                @php($d = $row['data'])
                <div class="onizleme-kart @if($row['mukerrer']) mukerrer @endif">
                    <div class="onizleme-baslik">
                        <label class="satir-ici kalin">
                            <input type="checkbox" name="rows[{{ $i }}][kaydet]" value="1"
                                   @checked(! $row['mukerrer'])>
                            Kaydet — {{ $row['dosya'] }}
                        </label>
                        @if ($row['mukerrer'])
                            <span class="rozet rozet-hata">MÜKERRER: Bu pusula no zaten kayıtlı</span>
                        @endif
                    </div>

                    @if ($row['warnings'])
                        <ul class="uyari-listesi">
                            @foreach ($row['warnings'] as $w)
                                <li>⚠️ {{ $w }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <input type="hidden" name="rows[{{ $i }}][tmp_path]" value="{{ $row['tmp_path'] }}">
                    <input type="hidden" name="rows[{{ $i }}][dosya]" value="{{ $row['dosya'] }}">

                    <div class="form-izgara sik">
                        <label>Tarih
                            <input type="date" name="rows[{{ $i }}][tarih]" value="{{ $d['tarih'] ?? '' }}">
                        </label>
                        <label>Pusula No
                            <input type="text" name="rows[{{ $i }}][pusula_no]" value="{{ $d['pusula_no'] ?? '' }}">
                        </label>
                        <label>Ayar
                            <input type="number" min="1" max="24" name="rows[{{ $i }}][ayar]" value="{{ $d['ayar'] ?? '' }}">
                        </label>
                        <label>Gram
                            <input type="number" step="0.001" name="rows[{{ $i }}][gram]" value="{{ $d['gram'] ?? '' }}">
                        </label>
                        <label>Milyem
                            <input type="number" step="0.0001" name="rows[{{ $i }}][milyem]" value="{{ $d['milyem'] ?? '' }}">
                        </label>
                        <label>Altın Tutar
                            <input type="number" step="0.01" name="rows[{{ $i }}][altin_tutar]" value="{{ $d['altin_tutar'] ?? '' }}">
                        </label>
                        <label>İşçilik
                            <input type="number" step="0.01" name="rows[{{ $i }}][iscilik_tutar]" value="{{ $d['iscilik_tutar'] ?? '' }}">
                        </label>
                        <label>KDV
                            <input type="number" step="0.01" name="rows[{{ $i }}][kdv_tutar]" value="{{ $d['kdv_tutar'] ?? '' }}">
                        </label>
                        <label>TOTAL
                            <input type="number" step="0.01" name="rows[{{ $i }}][total]" value="{{ $d['total'] ?? '' }}">
                        </label>
                        <label>Cinsi
                            <input type="text" name="rows[{{ $i }}][cinsi]" list="pusula-cinsleri" value="{{ $d['cinsi'] ?? 'İADE' }}">
                        </label>
                        <label>İade Edilen Fatura No
                            <input type="text" name="rows[{{ $i }}][fatura_no]" value="{{ $d['fatura_no'] ?? '' }}">
                        </label>
                        <label>İade Edilen Fatura Tarihi
                            <input type="date" name="rows[{{ $i }}][fatura_tarihi]" value="{{ $d['fatura_tarihi'] ?? '' }}">
                        </label>
                        <label class="satir-ici">
                            <input type="checkbox" name="rows[{{ $i }}][iptal]" value="1" @checked($d['iptal'] ?? false)>
                            İptal (toplamlara katılmaz)
                        </label>
                    </div>
                </div>
            @endforeach

            <datalist id="pusula-cinsleri">
                @foreach (config('kuyum.pusula_cinsleri') as $cins)
                    <option value="{{ $cins }}">
                @endforeach
            </datalist>

            <div class="form-alt">
                <button type="submit" class="btn btn-birincil">Seçilenleri Kaydet</button>
                <a class="btn" href="{{ route('fatura.yukle') }}">Vazgeç</a>
            </div>
        </form>
    </section>
@endsection
