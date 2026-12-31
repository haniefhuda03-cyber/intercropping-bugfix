@extends('layouts.base')
@section('body', 'storybook')
@section('title', 'Pemantauan kebun')
@section('content')
<x-dawn />
<section class="hero" id="beranda" aria-labelledby="intro">
    <div class="hero-copy">
        <p class="eyebrow"><x-icon name="leaf" /> Pertanian cerdas</p>
        <h1 id="intro">Pantau kebun,<br><em>lebih dekat.</em></h1>
        <p>Lihat suhu udara, kelembapan tanah, dan aktivitas penyiraman dari sensor di kebun Anda.</p>
        <div class="hero-links">
            <a class="button" href="{{ auth()->check() ? '/dashboard' : '/login' }}">Buka dasbor <x-icon name="right" /></a>
            <a href="#fitur" class="explore"><x-icon name="down" />Jelajahi fitur</a>
        </div>
    </div>
    <div class="landscape">
        <div class="morning" aria-hidden="true"></div>
        <div class="sky" aria-hidden="true">
            <svg viewBox="0 0 160 56" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <path d="M4 28q12-3 17 6 3-11 17-14M64 11q16 0 21 12 7-14 23-16M113 41q11-2 16 6 5-10 16-11"/>
            </svg>
        </div>
        <div class="sensors" role="group" aria-label="Jelajahi sensor kebun">
            @foreach([
                ['sun', 'Cahaya', 'Sensor BH1750 mengukur cahaya dalam lux. Perangkat memakai bacaan ini untuk mengatur relay penyiraman.'],
                ['temp', 'Suhu udara', 'Sensor di kebun mengukur suhu udara dalam °C dan kelembapan udara dalam persen.'],
                ['statussiram', 'Kelembapan tanah', 'Sensor tanah mencatat kelembapan dalam persen. Bandingkan perubahannya dari waktu ke waktu di dasbor.'],
            ] as [$icon, $label, $description])
                <details name="sensor" class="pin">
                    <summary><x-icon :name="$icon" /><span>{{ $label }}</span></summary>
                    <p>{{ $description }}</p>
                </details>
            @endforeach
        </div>
    </div>
    <div class="motion-tools">
        <button id="motion" hidden aria-label="Jeda animasi"><x-icon name="pause" /><x-icon name="play" /></button>
    </div>
    <svg class="hill" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 16Q220 63 510 33T1030 30Q1240 59 1440 8V64H0Z"/>
    </svg>
</section>

<section class="chapter" id="fitur" aria-labelledby="features">
    <p class="eyebrow">Fitur pemantauan</p>
    <h2 id="features">Membaca tanda dari <em>kebun.</em></h2>
    <x-guide :items="[
        ['sensor', 'Ringkasan', 'Tujuh bacaan dalam satu pandangan.', 'Lihat suhu, kelembapan udara dan tanah, pH, cahaya, eCO₂ serta TVOC. Bandingkan grafiknya untuk melihat apa yang berubah.', 'dashboard', 'dashboard'],
        ['histori', 'Histori', 'Telusuri perubahan di tiap petak.', 'Pilih tanggal dan jam, lalu unduh bacaan yang Anda perlukan dalam format CSV atau Excel.', 'tabelhistori', 'tabelhistori'],
        ['siram', 'Penyiraman', 'Kapan relay terakhir menyala?', 'Periksa status ON atau OFF dan waktu laporan terakhir. Untuk memastikan air benar-benar mengalir, periksa langsung di kebun.', 'statussiram', 'statussiram']
    ]" />
</section>
<section class="journey" id="cara-kerja" aria-labelledby="flow">
    <div class="chapter">
        <p class="eyebrow">Cara kerja</p>
        <h2 id="flow">Dari sensor ke <em>layar Anda.</em></h2>
        <x-guide :steps="true" :items="[
            ['baca', 'Baca', 'Sensor membaca kondisi kebun.', 'ESP32 membaca sensor di setiap petak. Intensitas cahaya dari BH1750 menentukan kapan relay penyiraman menyala atau mati.', 'leaf', null],
            ['kirim', 'Kirim', 'Bacaan dikirim dan diperiksa.', 'Perangkat mengirim data melalui MQTT. Server memeriksa bacaan yang masuk sebelum menyimpannya untuk histori.', 'device', null],
            ['pantau', 'Pantau', 'Periksa perubahan dari dasbor.', 'Pilih petak, baca waktu pengukuran dan bandingkan tren sensor. Jika data terlambat, dasbor menandai bacaan terakhir.', 'chart', null]
        ]" />
    </div>
</section>
@endsection
@section('footer')
<footer>
    <div class="sunset">
        <h2>Lihat kebun Anda hari ini.</h2>
        <a class="button" href="{{ auth()->check() ? '/dashboard' : '/login' }}">Buka dasbor <x-icon name="right" /></a>
        <img src="/image/senja.webp" width="1536" height="546" alt="" loading="lazy">
    </div>
    <x-site-links />
    <div class="wordmark" aria-hidden="true">@foreach(str_split('Intercropping') as $letter)<span><span>{{ $letter }}</span></span>@endforeach</div>
</footer>
@endsection
