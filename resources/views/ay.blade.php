@extends('layouts.app')

@section('baslik', ay_adi($ay) . ' ' . $yil . ' — Fatura Takip')

@section('icerik')
    @php
        $onceki = \Carbon\Carbon::create($yil, $ay, 1)->subMonth();
        $sonraki = \Carbon\Carbon::create($yil, $ay, 1)->addMonth();
    @endphp

    <div class="ay-baslik">
        <a class="btn" href="{{ route('ay.show', ['yil' => $onceki->year, 'ay' => $onceki->month]) }}">← {{ ay_adi($onceki->month) }}</a>
        <div class="ay-secici">
            <h1>{{ ay_adi($ay) }} {{ $yil }}</h1>
            <form id="ay-sec-form" method="get" action="#">
                <select id="ay-sec" data-yil-mevcut="{{ $yil }}">
                    @foreach (range(1, 12) as $a)
                        <option value="{{ $a }}" @selected($a === $ay)>{{ ay_adi($a) }}</option>
                    @endforeach
                </select>
                <select id="yil-sec">
                    @foreach (range(2025, 2032) as $y)
                        <option value="{{ $y }}" @selected($y === $yil)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a class="btn" href="{{ route('ay.excel', ['yil' => $yil, 'ay' => $ay]) }}">📥 Excel İndir</a>
        </div>
        <a class="btn" href="{{ route('ay.show', ['yil' => $sonraki->year, 'ay' => $sonraki->month]) }}">{{ ay_adi($sonraki->month) }} →</a>
    </div>

    {{-- ======================= 1) KESİLEN FATURALAR ======================= --}}
    <section class="bolum">
        <h2>{{ ay_adi($ay) }} {{ $yil }} KESİLEN FATURA LİSTESİ @if($satislar->isNotEmpty())<span class="adet-rozet">{{ $satislar->count() }} adet</span>@endif</h2>
        @if ($satislar->isEmpty())
            <p class="bos">Bu ay için satış faturası yok. <a href="{{ route('fatura.yukle') }}">PDF yükleyin</a> veya <a href="{{ route('fatura.create') }}">elle ekleyin</a>.</p>
        @else
            <div class="tablo-kaydir">
                <table>
                    <thead>
                    <tr>
                        <th class="s">#</th>
                        <th>CİNSİ</th><th>TİPİ</th><th>TARİH</th><th>FATURA NO</th><th>AYAR</th>
                        <th class="s">GRAM</th><th class="s">MİLYEM</th><th class="s">HAS</th>
                        <th class="s">ALTIN TUTAR</th><th class="s">İŞÇİLİK</th><th class="s">KDV</th><th class="s">TOTAL</th>
                        <th>SATIŞ YERİ</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($satislar as $f)
                        <tr @class(['iptal-satir' => $f->iptal])>
                            <td class="s sira">{{ $loop->iteration }}</td>
                            <td>{{ $f->fatura_cinsi }}</td>
                            <td>{{ $f->fatura_tipi }}</td>
                            <td>{{ $f->tarih->format('d.m.Y') }}</td>
                            <td>
                                {{ $f->fatura_no }} @if($f->iptal)<span class="rozet rozet-hata">İPTAL</span>@endif
                                @if($f->stok_haric)<span class="rozet rozet-gri" title="Sadece işçilik; gram stok hesaplarına katılmaz">STOK HARİCİ</span>@endif
                                @if ($f->alici)<span class="alici-adi">{{ $f->alici }}</span>@endif
                            </td>
                            <td>{{ $f->ayarGosterim() }}</td>
                            <td class="s">{{ sayi($f->gram) }}</td>
                            <td class="s">{{ $f->milyem !== null ? sayi($f->milyem, 3) : '' }}</td>
                            <td class="s">{{ sayi($f->has_gram) }}</td>
                            <td class="s">{{ tl($f->altin_tutar) }}</td>
                            <td class="s">{{ tl($f->iscilik_tutar) }}</td>
                            <td class="s">{{ tl($f->kdv_tutar) }}</td>
                            <td class="s kalin">{{ tl($f->total) }}</td>
                            <td>{{ $f->satis_yeri }}</td>
                            <td class="islem">
                                @if ($f->pdf_path)<a href="{{ route('fatura.pdf', $f) }}" target="_blank" title="PDF'i aç">📄</a>@endif
                                <a href="{{ route('fatura.edit', $f) }}" title="Düzenle">✏️</a>
                                <form method="post" action="{{ route('fatura.destroy', $f) }}" class="sil-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Sil">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="6">TOTAL</td>
                        <td class="s">{{ sayi($satisToplam['gram']) }}</td>
                        <td></td>
                        <td class="s">{{ sayi($satisToplam['has']) }}</td>
                        <td class="s">{{ tl($satisToplam['altin']) }}</td>
                        <td class="s">{{ tl($satisToplam['iscilik']) }}</td>
                        <td class="s">{{ tl($satisToplam['kdv']) }}</td>
                        <td class="s">{{ tl($satisToplam['total']) }}</td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>

            <div class="ozet-kutular">
                <table class="mini-tablo">
                    <thead><tr><th>AYAR</th><th class="s">GRAM</th><th class="s">MİLYEM</th><th class="s">HAS</th></tr></thead>
                    <tbody>
                    @foreach ($ayarDokum as $d)
                        <tr>
                            <td>{{ $d['ayar'] ? $d['ayar'] . ' AYAR' : 'AYAR BELİRSİZ' }}</td>
                            <td class="s">{{ sayi($d['gram']) }}</td>
                            <td class="s">{{ $d['milyem'] !== null ? sayi($d['milyem'], 3) : '' }}</td>
                            <td class="s">{{ sayi($d['has']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="3">TOPLAM HAS</td><td class="s">{{ sayi($toplamHas) }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </section>

    {{-- ======================= 2) GİDER PUSULASI ======================= --}}
    <section class="bolum">
        <h2>GİDER PUSULASI @if($pusulalar->isNotEmpty())<span class="adet-rozet">{{ $pusulalar->count() }} adet</span>@endif <a class="btn btn-kucuk" href="{{ route('pusula.create') }}">+ Ekle</a></h2>
        @if ($pusulalar->isEmpty())
            <p class="bos">Bu ay için gider pusulası yok.</p>
        @else
            <div class="tablo-kaydir">
                <table>
                    <thead>
                    <tr>
                        <th class="s">#</th>
                        <th>TARİH</th><th>PUSULA NO</th><th>AYAR</th>
                        <th class="s">GRAM</th><th class="s">MİLYEM</th><th class="s">HAS</th>
                        <th class="s">ALTIN TUTAR</th><th class="s">İŞÇİLİK</th><th class="s">KDV</th><th class="s">TOTAL</th>
                        <th>CİNSİ</th><th>FATURA TARİHİ</th><th>FATURA NO</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($pusulalar as $p)
                        <tr @class(['iptal-satir' => $p->iptal])>
                            <td class="s sira">{{ $loop->iteration }}</td>
                            <td>{{ $p->tarih->format('d.m.Y') }}</td>
                            <td>{{ $p->pusula_no }} @if($p->iptal)<span class="rozet rozet-hata">İPTAL</span>@endif</td>
                            <td>{{ $p->ayar }}</td>
                            <td class="s">{{ sayi($p->gram) }}</td>
                            <td class="s">{{ $p->milyem !== null ? sayi($p->milyem, 3) : '' }}</td>
                            <td class="s">{{ sayi($p->has_gram) }}</td>
                            <td class="s">{{ tl($p->altin_tutar) }}</td>
                            <td class="s">{{ tl($p->iscilik_tutar) }}</td>
                            <td class="s">{{ tl($p->kdv_tutar) }}</td>
                            <td class="s kalin">{{ tl($p->total) }}</td>
                            <td>{{ $p->cinsi }}</td>
                            <td>{{ $p->fatura_tarihi?->format('d.m.Y') }}</td>
                            <td>{{ $p->fatura_no }}</td>
                            <td class="islem">
                                @if ($p->pdf_path)<a href="{{ route('pusula.pdf', $p) }}" target="_blank" title="PDF'i aç">📄</a>@endif
                                <a href="{{ route('pusula.edit', $p) }}" title="Düzenle">✏️</a>
                                <form method="post" action="{{ route('pusula.destroy', $p) }}" class="sil-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Sil">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4">TOPLAM</td>
                        <td class="s">{{ sayi($pusulaToplam['gram']) }}</td>
                        <td></td>
                        <td class="s">{{ sayi($pusulaToplam['has']) }}</td>
                        <td class="s">{{ tl($pusulaToplam['altin']) }}</td>
                        <td class="s">{{ tl($pusulaToplam['iscilik']) }}</td>
                        <td class="s">{{ tl($pusulaToplam['kdv']) }}</td>
                        <td class="s">{{ tl($pusulaToplam['total']) }}</td>
                        <td colspan="4"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    {{-- ======================= 3) DÜŞÜLECEK STOK ======================= --}}
    @if ($stok->isNotEmpty())
        <section class="bolum">
            <h2>DÜŞÜLECEK STOK (SATIŞ − İADE = KALAN)</h2>
            @foreach ($stok as $s)
                <h3>{{ $s['ayar'] ? $s['ayar'] . ' AYAR' : 'AYAR BELİRSİZ' }}</h3>
                <div class="tablo-kaydir">
                    <table class="mini-tablo">
                        <thead>
                        <tr>
                            <th>CİNSİ</th><th class="s">GRAM</th><th class="s">HAS</th>
                            <th class="s">ALTIN TUTAR</th><th class="s">İŞÇİLİK</th><th class="s">KDV</th><th class="s">TOTAL</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>SATIŞ FATURASI</td>
                            <td class="s">{{ sayi($s['satis']['gram']) }}</td>
                            <td class="s">{{ sayi($s['satis']['has']) }}</td>
                            <td class="s">{{ tl($s['satis']['altin']) }}</td>
                            <td class="s">{{ tl($s['satis']['iscilik']) }}</td>
                            <td class="s">{{ tl($s['satis']['kdv']) }}</td>
                            <td class="s">{{ tl($s['satis']['total']) }}</td>
                        </tr>
                        <tr>
                            <td>İADE PUSULASI</td>
                            <td class="s">{{ sayi($s['iade']['gram']) }}</td>
                            <td class="s">{{ sayi($s['iade']['has']) }}</td>
                            <td class="s">{{ tl($s['iade']['altin']) }}</td>
                            <td class="s">{{ tl($s['iade']['iscilik']) }}</td>
                            <td class="s">{{ tl($s['iade']['kdv']) }}</td>
                            <td class="s">{{ tl($s['iade']['total']) }}</td>
                        </tr>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td>KALAN</td>
                            <td class="s">{{ sayi($s['kalan']['gram']) }}</td>
                            <td class="s">{{ sayi($s['kalan']['has']) }}</td>
                            <td class="s">{{ tl($s['kalan']['altin']) }}</td>
                            <td class="s">{{ tl($s['kalan']['iscilik']) }}</td>
                            <td class="s">{{ tl($s['kalan']['kdv']) }}</td>
                            <td class="s">{{ tl($s['kalan']['total']) }}</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            @endforeach
        </section>
    @endif

    {{-- ======================= 4) GELEN FATURA ======================= --}}
    <section class="bolum">
        <h2>GELEN FATURA @if($gelenler->isNotEmpty())<span class="adet-rozet">{{ $gelenler->count() }} adet</span>@endif <a class="btn btn-kucuk" href="{{ route('fatura.create', ['yon' => 'gelen']) }}">+ Ekle</a></h2>
        @if ($gelenler->isEmpty())
            <p class="bos">Bu ay için gelen fatura yok.</p>
        @else
            <div class="tablo-kaydir">
                <table>
                    <thead>
                    <tr>
                        <th class="s">#</th>
                        <th>CİNSİ</th><th>TİPİ</th><th>TARİH</th><th>FATURA NO</th><th>AYAR</th>
                        <th class="s">GRAM</th><th class="s">HAS</th>
                        <th class="s">ALTIN TUTAR</th><th class="s">İŞÇİLİK</th><th class="s">KDV</th><th class="s">TOTAL</th>
                        <th>FİRMA</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($gelenler as $g)
                        <tr @class(['iptal-satir' => $g->iptal])>
                            <td class="s sira">{{ $loop->iteration }}</td>
                            <td>{{ $g->fatura_cinsi }}</td>
                            <td>{{ $g->fatura_tipi }}</td>
                            <td>{{ $g->tarih->format('d.m.Y') }}</td>
                            <td>{{ $g->fatura_no }} @if($g->iptal)<span class="rozet rozet-hata">İPTAL</span>@endif</td>
                            <td>{{ $g->ayarGosterim() }}</td>
                            <td class="s">{{ sayi($g->gram) }}</td>
                            <td class="s">{{ sayi($g->has_gram) }}</td>
                            <td class="s">{{ tl($g->altin_tutar) }}</td>
                            <td class="s">{{ tl($g->iscilik_tutar) }}</td>
                            <td class="s">{{ tl($g->kdv_tutar) }}</td>
                            <td class="s kalin">{{ tl($g->total) }}</td>
                            <td>{{ $g->firma }}</td>
                            <td class="islem">
                                @if ($g->pdf_path)<a href="{{ route('fatura.pdf', $g) }}" target="_blank" title="PDF'i aç">📄</a>@endif
                                <a href="{{ route('fatura.edit', $g) }}" title="Düzenle">✏️</a>
                                <form method="post" action="{{ route('fatura.destroy', $g) }}" class="sil-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Sil">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="6">TOPLAM</td>
                        <td class="s">{{ sayi($gelenToplam['gram']) }}</td>
                        <td class="s">{{ sayi($gelenToplam['has']) }}</td>
                        <td class="s">{{ tl($gelenToplam['altin']) }}</td>
                        <td class="s">{{ tl($gelenToplam['iscilik']) }}</td>
                        <td class="s">{{ tl($gelenToplam['kdv']) }}</td>
                        <td class="s">{{ tl($gelenToplam['total']) }}</td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    {{-- ======================= 5) ELDEKİ STOK ======================= --}}
    @if ($eldekiStok['satirlar']->isNotEmpty() || $eldekiStok['baslangic_has'] != 0 || $eldekiStok['duzeltme'])
        <section class="bolum" id="eldeki-stok">
            <h2>ELDEKİ STOK <a class="btn btn-kucuk" href="{{ route('stok.show') }}">Başlangıç stoğunu düzenle</a></h2>
            <div class="tablo-kaydir">
                <table class="mini-tablo">
                    <thead>
                    <tr>
                        <th>AYAR</th>
                        <th class="s">+ GELEN (g)</th>
                        <th class="s">+ İADE (g)</th>
                        <th class="s">− SATIŞ (g)</th>
                        <th class="s">ELDEKİ (g)</th>
                        <th class="s">ELDEKİ HAS</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($eldekiStok['satirlar'] as $d)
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
                        <td colspan="5">+ ÖNCEKİ AYDAN DEVİR (HAS)</td>
                        <td class="s">{{ sayi($eldekiStok['baslangic_has']) }}</td>
                    </tr>
                    <tr class="duzeltme-satir">
                        <td colspan="5">
                            <form method="post" action="{{ route('stok.duzeltme', ['yil' => $yil, 'ay' => $ay]) }}" class="duzeltme-form">
                                @csrf
                                <span>± HAS DÜZELTME</span>
                                <input type="text" name="has" inputmode="decimal" placeholder="+2,50 / -1,25"
                                       value="{{ $eldekiStok['duzeltme'] ? rtrim(rtrim(number_format($eldekiStok['duzeltme']->has_gram, 4, ',', ''), '0'), ',') : '' }}"
                                       title="Bu ayın toplam has'ına eklenecek değer. Eksi için başına - koyun. Silmek için boş bırakıp kaydedin.">
                                <input type="text" name="aciklama" maxlength="255" placeholder="Açıklama (sayım farkı, fire...)"
                                       value="{{ $eldekiStok['duzeltme']->aciklama ?? '' }}">
                                <button type="submit" class="btn btn-kucuk">Kaydet</button>
                            </form>
                            @error('has')<div class="negatif">{{ $message }}</div>@enderror
                        </td>
                        <td class="s @if($eldekiStok['duzeltme_has'] < 0) negatif @endif">
                            {{ $eldekiStok['duzeltme_has'] > 0 ? '+' : '' }}{{ sayi($eldekiStok['duzeltme_has']) }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">TOPLAM ELDEKİ HAS</td>
                        <td class="s @if($eldekiStok['toplam_has'] < 0) negatif @endif">{{ sayi($eldekiStok['toplam_has']) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    @endif
@endsection
