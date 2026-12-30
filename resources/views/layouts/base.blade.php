<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="/theme.js"></script>
    <title>@yield('title') · Intercropping</title>
    @if(request()->is('/') || request()->routeIs('login','register','password.request'))
        <link rel="preload" as="image" href="/image/img.jpg" media="(min-width:781px)">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body')">
<a href="#main" class="skip">Lewati ke isi</a>
<header><nav aria-label="Navigasi utama">
    <a href="/" class="brand"><span><x-icon name="leaf" /></span>Intercropping</a>
    @auth
        <div class="routes">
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
    <label class="theme"><x-icon name="theme" />
        <select id="theme" aria-label="Tema">
            <option value="system">Sistem</option>
            <option value="light">Terang</option>
            <option value="dark">Gelap</option>
        </select>
    </label>
    @auth
        <form action="{{ route('logout') }}" method="post">@csrf<button class="quiet" aria-label="Keluar"><x-icon name="logout" /><span>Keluar</span></button></form>
    @else
        <div class="guest">
            <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
            <a class="button" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Daftar</a>
        </div>
    @endauth
</nav></header>
<main id="main">
    @if(session('status'))<p class="note" role="status">{{ ['verification-failed'=>'Gagal mengirim tautan verifikasi. Silakan kirim ulang.', 'verification-link-sent'=>'Tautan verifikasi dikirim.', 'profile-updated'=>'Profil disimpan.', 'password-updated'=>'Kata sandi diperbarui.'][session('status')] ?? session('status') }}</p>@endif
    @foreach($errors->getBags() as $bag)
        <ul class="note error" role="alert">@foreach($bag->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endforeach
    @yield('content')
</main>
</body>
</html>
