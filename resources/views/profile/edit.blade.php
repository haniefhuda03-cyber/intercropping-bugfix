@extends('layouts.base')
@section('title', 'Profil')
@section('content')
<div class="garden-title"><p class="eyebrow">Pengaturan akun</p><h1>Profil</h1></div>
<div class="grid-cards">
    <form class="panel stack" action="/profile" method="post">
        @csrf @method('PATCH')
        <h2><x-icon name="profile" /> Data akun</h2>
        <x-field name="name" label="Nama lengkap" :value="$user->name" />
        <x-field name="username" label="Nama pengguna" :value="$user->username" auto="username" />
        <x-field name="email" label="Email" type="email" :value="$user->email" auto="email" />
        <x-field name="current_password" label="Kata sandi saat ini jika mengganti email" type="password" auto="current-password" :required="false" />
        <button>Simpan profil</button>
        @unless($user->hasVerifiedEmail())<a href="/verify-email">Verifikasi email</a>@endunless
    </form>
    <form class="panel stack" action="/password" method="post">
        @csrf @method('PUT')
        <h2><x-icon name="admin" /> Keamanan</h2>
        <x-field name="current_password" label="Kata sandi saat ini" type="password" auto="current-password" />
        @include('auth.password-fields')
        <button>Ganti kata sandi</button>
    </form>
</div>
@unless($user->is_admin)
    <details class="panel">
        <summary>Hapus akun</summary>
        <form class="stack" method="post" action="/profile">@csrf @method('DELETE')
            <p>Akun dan akses perangkat Anda akan dihapus permanen.</p>
            <x-field name="password" label="Konfirmasi kata sandi" type="password" auto="current-password" />
            <button class="danger">Hapus permanen</button>
        </form>
    </details>
@endunless
@endsection
