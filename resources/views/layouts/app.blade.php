<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('baslik', 'Fatura Takip')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<nav class="ust-menu">
    <div class="menu-ic">
        <a class="marka" href="{{ route('ay.show', ['yil' => now()->year, 'ay' => now()->month]) }}">💍 Fatura Takip</a>
        <div class="menu-linkler">
            <a href="{{ route('ay.show', ['yil' => now()->year, 'ay' => now()->month]) }}">Bu Ay</a>
            <a href="{{ route('yil.show', ['yil' => now()->year]) }}">Yıllık Özet</a>
            <a href="{{ route('stok.show') }}">Stok</a>
            <a href="{{ route('fatura.create') }}">+ Fatura</a>
            <a href="{{ route('pusula.create') }}">+ Gider Pusulası</a>
            <a class="btn btn-birincil" href="{{ route('fatura.yukle') }}">📄 PDF Yükle</a>
            @if(config('panel.login_url'))
                {{-- Tek giriş: dianorapanel.com portalına dönüş (sadece canlıda görünür) --}}
                <a href="{{ preg_replace('#/login/?$#', '', config('panel.login_url')) }}" title="Dianora Panel">⬅ Panel</a>
            @endif
        </div>
    </div>
</nav>

<main class="icerik">
    @if (session('basari'))
        <div class="uyari uyari-basari">{{ session('basari') }}</div>
    @endif
    @if (session('hatalar'))
        @foreach (session('hatalar') as $hata)
            <div class="uyari uyari-hata">{{ $hata }}</div>
        @endforeach
    @endif
    @if ($errors->any())
        <div class="uyari uyari-hata">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('icerik')
</main>

<script>window.MILYEM = @json(config('kuyum.milyem'));</script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
