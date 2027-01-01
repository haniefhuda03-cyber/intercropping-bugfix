<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="/theme.js"></script>
    <title>@yield('title') · Intercropping</title>
    @if(request()->is('/'))
        <meta data-page-meta name="description" content="Pantau suhu, kelembapan tanah, cahaya, dan status penyiraman kebun dari sensor ESP32. Lihat grafik dan unduh riwayat pengukuran di Intercropping.">
        <link data-page-meta rel="canonical" href="{{ url('/') }}">
    @endif
    <link rel="icon" href="/image/kebun.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/css/storybook.css', 'resources/js/app.js'])
</head>
<body data-shell id="top" class="@yield('body')">
<a href="#main" class="skip">Lewati ke isi</a>
<header><nav aria-label="Navigasi utama">
    <a href="/" class="brand"><img src="/image/kebun.svg" width="40" height="40" alt="">Intercropping</a>
    @guest
        <div class="tour dock" id="tour">
            <a href="/#beranda">Beranda</a>
            <a href="/#fitur">Fitur</a>
            <a href="/#cara-kerja">Cara kerja</a>
            <a class="menu-signup" href="{{ route('register') }}">Daftar</a>
        </div>
    @endguest
    @auth
        <div class="routes dock" id="routes">
            @if(auth()->user()->hasVerifiedEmail())
                @foreach(['dashboard'=>'Ringkasan','tabelhistori'=>'Histori','statussiram'=>'Penyiraman'] as $key=>$label)
                    <a href="{{ route($key, isset($active) ? ['device_id' => $active->id] : []) }}" @if(request()->routeIs($key)) aria-current="page" @endif>
                        <x-icon :name="$key" />{{ $label }}
                    </a>
                @endforeach
                @can('manage-devices')
                    <a href="{{ route('admin') }}" @if(request()->routeIs('admin')) aria-current="page" @endif><x-icon name="admin" />Admin</a>
                @endcan
            @endif
            <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit')) aria-current="page" @endif><x-icon name="profile" />Profil</a>
        </div>
    @endauth
    @auth
        <button id="quick" class="quiet" hidden aria-label="Akses cepat" aria-haspopup="dialog" aria-controls="commands"
            aria-keyshortcuts="Control+k Meta+k" title="Akses cepat (Ctrl + K atau ⌘K)"><x-icon name="search" /></button>
    @endauth
    <x-appearance />
    @auth
        <form action="{{ route('logout') }}" method="post">@csrf<button class="danger logout" aria-label="Keluar" title="Keluar"><x-icon name="logout" /><span>Keluar</span></button></form>
    @else
        <div class="guest">
            <a class="signin" href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif><x-icon name="login" />Masuk</a>
            <a class="button" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Daftar <x-icon name="up-right" /></a>
        </div>
    @endauth
    @if(auth()->guest() || request()->is('/'))
        <button id="menu" class="quiet" aria-label="Menu" aria-controls="{{ auth()->check() ? 'routes' : 'tour' }}" aria-expanded="false"><x-icon name="menu" /></button>
    @endif
</nav></header>
<div class="sr-only" role="status" id="navigation-status"></div>
<main id="main" tabindex="-1">
    @if(session('status'))<p class="note" role="status">{{ ['verification-failed'=>'Gagal mengirim tautan verifikasi. Silakan kirim ulang.', 'verification-link-sent'=>'Tautan verifikasi dikirim.', 'profile-updated'=>'Profil disimpan.', 'password-updated'=>'Kata sandi diperbarui.'][session('status')] ?? session('status') }}</p>@endif
    @foreach($errors->getBags() as $bag)
        <ul class="note error" role="alert">@foreach($bag->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endforeach
    @yield('content')
</main>
@yield('footer')
<x-preferences />
@auth <x-commands /> @endauth
</body>
</html>
