@extends('layouts.base')
@section('body', 'orchard')
@section('title', 'Pemantauan kebun')
@section('content')
    <section class="hero">
        <p class="eyebrow">Smart Farm</p>
        <h1>Kondisi kebun<br>dalam satu <em>tampilan.</em></h1>
        <p>Lihat tren suhu, kelembapan tanah, dan laporan penyiraman dari perangkat di kebun Anda.</p>
        @auth
            <a href="/dashboard" class="button">Buka ringkasan →</a>
        @else
            <a href="/login" class="button">Masuk ke kebun →</a>
        @endauth
    </section>
@endsection
