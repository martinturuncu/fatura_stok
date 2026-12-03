@extends('layouts.app')

@section('baslik', $yil . ' Yıllık Özet — Fatura Takip')

@section('icerik')
    <div class="ay-baslik">
        <a class="btn" href="{{ route('yil.show', ['yil' => $yil - 1]) }}">← {{ $yil - 1 }}</a>
        <h1>{{ $yil }} YILLIK ÖZET</h1>
        <a class="btn" href="{{ route('yil.show', ['yil' => $yil + 1]) }}">{{ $yil + 1 }} →</a>
    </div>

    <section class="bolum">
        <div class="tablo-kaydir">
            <table>
                <thead>
                <tr>
                    <th rowspan="2">AY</th>
                    <th colspan="4" class="grup">SATIŞ</th>
                    <th colspan="3" class="grup">İADE (PUSULA)</th>
                    <th colspan="3" class="grup">KALAN</th>
                    <th colspan="2" class="grup">GELEN FATURA</th>
                </tr>
                <tr>
                    <th class="s">ADET</th><th class="s">GRAM</th><th class="s">HAS</th><th class="s">TOTAL</th>
                    <th class="s">GRAM</th><th class="s">HAS</th><th class="s">TOTAL</th>
                    <th class="s">GRAM</th><th class="s">HAS</th><th class="s">TOTAL</th>
                    <th class="s">GRAM</th><th class="s">TOTAL</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($aylar as $a)
                    <tr>
                        <td><a href="{{ route('ay.show', ['yil' => $yil, 'ay' => $a['ay']]) }}">{{ ay_adi($a['ay']) }}</a></td>
                        <td class="s">{{ $a['satis']['adet'] ?: '' }}</td>
                        <td class="s">{{ $a['satis']['gram'] ? sayi($a['satis']['gram']) : '' }}</td>
                        <td class="s">{{ $a['satis']['has'] ? sayi($a['satis']['has']) : '' }}</td>
                        <td class="s">{{ $a['satis']['total'] ? tl($a['satis']['total']) : '' }}</td>
                        <td class="s">{{ $a['iade']['gram'] ? sayi($a['iade']['gram']) : '' }}</td>
                        <td class="s">{{ $a['iade']['has'] ? sayi($a['iade']['has']) : '' }}</td>
                        <td class="s">{{ $a['iade']['total'] ? tl($a['iade']['total']) : '' }}</td>
                        <td class="s">{{ $a['satis']['gram'] || $a['iade']['gram'] ? sayi($a['kalan']['gram']) : '' }}</td>
                        <td class="s">{{ $a['satis']['has'] || $a['iade']['has'] ? sayi($a['kalan']['has']) : '' }}</td>
                        <td class="s">{{ $a['satis']['total'] || $a['iade']['total'] ? tl($a['kalan']['total']) : '' }}</td>
                        <td class="s">{{ $a['gelen']['gram'] ? sayi($a['gelen']['gram']) : '' }}</td>
                        <td class="s">{{ $a['gelen']['total'] ? tl($a['gelen']['total']) : '' }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <td>TOPLAM</td>
                    <td class="s">{{ $satisYil['adet'] }}</td>
                    <td class="s">{{ sayi($satisYil['gram']) }}</td>
                    <td class="s">{{ sayi($satisYil['has']) }}</td>
                    <td class="s">{{ tl($satisYil['total']) }}</td>
                    <td class="s">{{ sayi($iadeYil['gram']) }}</td>
                    <td class="s">{{ sayi($iadeYil['has']) }}</td>
                    <td class="s">{{ tl($iadeYil['total']) }}</td>
                    <td class="s">{{ sayi($satisYil['gram'] - $iadeYil['gram']) }}</td>
                    <td class="s">{{ sayi($satisYil['has'] - $iadeYil['has']) }}</td>
                    <td class="s">{{ tl($satisYil['total'] - $iadeYil['total']) }}</td>
                    <td class="s">{{ sayi($gelenYil['gram']) }}</td>
                    <td class="s">{{ tl($gelenYil['total']) }}</td>
                </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection
