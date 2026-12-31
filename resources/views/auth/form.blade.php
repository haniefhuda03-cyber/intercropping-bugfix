@extends('layouts.base')
@section('body', 'orchard account')
@section('account-motion', 'on')
@section('title', $title)
@section('content')
<div @class(['account-book', 'reverse'=>in_array($mode, ['register','forgot','reset'])])>
<section class="compact">
    <p class="eyebrow">Akun Intercropping</p>
    <h1>{{ $title }}</h1>
    @if($mode === 'verify')
        @if(auth()->user()->email)
            <p>Verifikasi akun melalui tautan di email {{ auth()->user()->email }}.</p>
            <form action="{{ route('verification.send') }}" method="post">@csrf<button>Kirim ulang tautan</button></form>
        @else
            <p>Lengkapi alamat email di <a href="/profile">profil</a> untuk mengaktifkan akun lama.</p>
        @endif
    @else
        <form class="stack" method="post" action="{{ route($action) }}">
            @csrf
            @if($mode === 'register') <x-field name="name" label="Nama lengkap" auto="name" /> @endif
            @if(in_array($mode, ['login','register'])) <x-field name="username" label="Nama pengguna" auto="username" /> @endif
            @if(in_array($mode, ['register','forgot','reset']))
                <x-field name="email" label="Email" type="email" auto="email" :value="request('email','')" />
            @endif
            @if($mode === 'reset')<input type="hidden" name="token" value="{{ request()->route('token') }}">@endif
            @if(in_array($mode,['register','reset']))
                @include('auth.password-fields')
            @elseif($mode !== 'forgot')
                <x-field name="password" type="password" label="Kata sandi" auto="current-password" />
            @endif
            @if($mode === 'login')
                <div class="row">
                    <label class="remember"><input type="checkbox" name="remember"> Ingat saya</label>
                    <a href="/forgot-password">Lupa kata sandi?</a>
                </div>
            @endif
            <button>{{ $title }}</button>
        </form>
    @endif
    @if($mode === 'login')<p class="foot">Belum punya akun? <a href="/register">Daftar</a></p>
    @elseif(in_array($mode, ['register','forgot','reset']))<p class="foot"><a href="/login">Kembali ke halaman masuk</a></p>@endif
</section>
<aside class="orchard-view">
    <div>
        <x-icon name="leaf" />
        @if($mode === 'login')
            <h2>Baru di sini?</h2>
            <p>Buat akun untuk mengikuti perubahan di kebun Anda.</p>
            <a class="button" href="/register">Daftar</a>
        @elseif(in_array($mode, ['register','forgot','reset']))
            <h2>Selamat datang kembali.</h2>
            <p>Sudah punya akun? Lanjutkan pemantauan kebun Anda.</p>
            <a class="button" href="/login">Masuk</a>
        @else
            <h2>Kabar dari kebun.</h2>
            <p>Ikuti perubahan di tiap petak, dari cahaya pagi hingga penyiraman terakhir.</p>
        @endif
    </div>
</aside>
</div>
@endsection
