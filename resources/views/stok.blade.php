@extends('layouts.app')

@section('baslik', 'Stok — Fatura Takip')

@section('icerik')
    <div class="ay-baslik">
        <h1>STOK DURUMU</h1>
    </div>

    <section class="bolum">
        <h2>MEVCUT STOK (BAŞLANGIÇ HAS + GELEN + İADE − SATIŞ)</h2>
        @if ($durum['satirlar']->isEmpty())
            <p class="bos">Henüz stok hareketi yok. Aşağıdan başlangıç stoğunuzu girin.</p>
        @else
            <div class="tablo-kaydir">
                <table>
                    <thead>
                    <tr>
                        <th>AYAR</th>
                        <th class="s">+ GELEN FATURA (g)</th>
                        <th class="s">+ İADE (g)</th>
                        <th class="s">− SATIŞ (g)</th>
                        <th class="s">ELDEKİ (g)</th>
                        <th class="s">ELDEKİ HAS</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($durum['satirlar'] as $d)
                        <tr>
                            <td>{{ $d['ayar'] }} AYAR</td>
                            <td class="s">{{ sayi($d['gelen']) }}</td>
                            <td class="s">{{ sayi($d['iade']) }}</td>
                            <td class="s">{{ sayi($d['satis']) }}</td>
                            <td class="s kalin @if($d['mevcut'] < 0) negatif @endif">{{ sayi($d['mevcut']) }}</td>
                            <td class="s @if($d['mevcut_has'] < 0) negatif @endif">{{ sayi($d['mevcut_has']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>HAREKET TOPLAMI (HAS)</td>
                        <td colspan="4"></td>
                        <td class="s @if($durum['hareket_has'] < 0) negatif @endif">{{ sayi($durum['hareket_has']) }}</td>
                    </tr>
                    <tr>
                        <td>+ BAŞLANGIÇ (HAS)</td>
                        <td colspan="4"></td>
                        <td class="s">{{ sayi($durum['baslangic_has']) }}</td>
                    </tr>
                    @if ($durum['duzeltme_has'] != 0)
                        <tr>
                            <td>± HAS DÜZELTMELERİ (TÜM AYLAR)</td>
                            <td colspan="4"></td>
                            <td class="s @if($durum['duzeltme_has'] < 0) negatif @endif">{{ sayi($durum['duzeltme_has']) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td>TOPLAM ELDEKİ HAS</td>
                        <td colspan="4"></td>
                        <td class="s kalin @if($durum['toplam_has'] < 0) negatif @endif">{{ sayi($durum['toplam_has']) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    <section class="bolum dar">
        <h2>BAŞLANGIÇ STOĞU</h2>
        <p class="aciklama">Programa başlarken elinizdeki stoğu tek bir has (g) değeri olarak girin; ayar bazında girmeye gerek yok. Toplam eldeki has bu değerin üzerine hareketler eklenerek hesaplanır.</p>

        <form method="post" action="{{ route('stok.kaydet') }}">
            @csrf
            <div class="form-izgara">
                <label>Başlangıç Has (g)
                    <input type="number" step="0.0001" min="0" name="has" required
                           value="{{ old('has', $durum['baslangic_has'] ?: '') }}">
                </label>
            </div>

            <div class="form-alt">
                <button type="submit" class="btn btn-birincil">Başlangıç Stoğunu Kaydet</button>
            </div>
        </form>
    </section>
@endsection
