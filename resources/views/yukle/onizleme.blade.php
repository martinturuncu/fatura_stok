@extends('layouts.app')

@section('baslik', 'PDF Önizleme — Fatura Takip')

@section('icerik')
    <section class="bolum">
        <h2>Okunan Faturalar — Kontrol Edin</h2>
        <p class="aciklama">Alanları kontrol edin, gerekirse düzeltin. "Kaydet" işaretli satırlar kaydedilir.</p>

        <form method="post" action="{{ route('fatura.yukle.kaydet') }}">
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
                            <span class="rozet rozet-hata">MÜKERRER: Bu fatura no bu tarihte zaten kayıtlı</span>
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
                    <input type="hidden" name="rows[{{ $i }}][direction]" value="{{ $yon }}">
                    <input type="hidden" name="rows[{{ $i }}][dosya]" value="{{ $row['dosya'] }}">

                    <div class="form-izgara sik">
                        <label>Cinsi
                            <select name="rows[{{ $i }}][fatura_cinsi]">
                                @foreach (config('kuyum.fatura_cinsleri') as $cins)
                                    <option value="{{ $cins }}" @selected(($d['fatura_cinsi'] ?? '') === $cins)>{{ $cins }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Tipi
                            <select name="rows[{{ $i }}][fatura_tipi]">
                                <option value="">—</option>
                                @foreach (config('kuyum.fatura_tipleri') as $tip)
                                    <option value="{{ $tip }}" @selected(($d['fatura_tipi'] ?? '') === $tip)>{{ $tip }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Tarih
                            <input type="date" name="rows[{{ $i }}][tarih]" value="{{ $d['tarih'] ?? '' }}">
                        </label>
                        <label>Fatura No
                            <input type="text" name="rows[{{ $i }}][fatura_no]" value="{{ $d['fatura_no'] ?? '' }}">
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
                        <label class="satir-ici">
                            <input type="checkbox" name="rows[{{ $i }}][stok_haric]" value="1" @checked($d['stok_haric'] ?? false)>
                            Stok harici (sadece işçilik)
                        </label>
                        @if ($yon === 'gelen')
                            <label>Firma
                                <input type="text" name="rows[{{ $i }}][firma]" value="{{ $d['firma'] ?? '' }}">
                            </label>
                        @else
                            <label>Satış Yeri
                                <input type="text" name="rows[{{ $i }}][satis_yeri]" list="satis-yerleri" value="{{ $d['satis_yeri'] ?? '' }}">
                            </label>
                            <label>Alıcı
                                <input type="text" name="rows[{{ $i }}][alici]" value="{{ $d['alici'] ?? '' }}">
                            </label>
                        @endif
                    </div>

                    @php($kalemler = ($d['kalemler'] ?? []) ?: [['ayar' => $d['ayar'] ?? null, 'gram' => $d['gram'] ?? null, 'milyem' => $d['milyem'] ?? null, 'altin_tutar' => $d['altin_tutar'] ?? null]])
                    <h4 class="kalem-baslik">Altın Kalemleri</h4>
                    <div class="tablo-kaydir">
                        <table class="mini-tablo">
                            <thead>
                            <tr><th>AYAR</th><th>GRAM</th><th>MİLYEM</th><th>ALTIN TUTAR (TL)</th><th></th></tr>
                            </thead>
                            <tbody class="onizleme-kalemler">
                            @foreach ($kalemler as $j => $kalem)
                                <tr>
                                    <td><input type="number" min="1" max="24" name="rows[{{ $i }}][kalemler][{{ $j }}][ayar]" value="{{ $kalem['ayar'] ?? '' }}"></td>
                                    <td><input type="number" step="0.001" name="rows[{{ $i }}][kalemler][{{ $j }}][gram]" value="{{ $kalem['gram'] ?? '' }}"></td>
                                    <td><input type="number" step="0.0001" name="rows[{{ $i }}][kalemler][{{ $j }}][milyem]" value="{{ $kalem['milyem'] ?? '' }}"></td>
                                    <td><input type="number" step="0.01" name="rows[{{ $i }}][kalemler][{{ $j }}][altin_tutar]" value="{{ $kalem['altin_tutar'] ?? '' }}"></td>
                                    <td><button type="button" class="kalem-sil" title="Kalemi sil">🗑️</button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <datalist id="satis-yerleri">
                @foreach (config('kuyum.satis_yerleri') as $yer)
                    <option value="{{ $yer }}">
                @endforeach
            </datalist>

            <div class="form-alt">
                <button type="submit" class="btn btn-birincil">Seçilenleri Kaydet</button>
                <a class="btn" href="{{ route('fatura.yukle') }}">Vazgeç</a>
            </div>
        </form>
    </section>
@endsection
