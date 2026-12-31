@extends('layouts.base')
@php($title = ['dashboard'=>'Ringkasan kebun','tabelhistori'=>'Histori sensor','statussiram'=>'Status penyiraman'][$page])
@section('title', $title)
@section('content')
<div class="row heading garden-title">
    <div><p class="eyebrow">Pemantauan kebun</p><h1>{{ $title }}</h1></div>
    @if($active)
        <x-device-picker :active="$active" :devices="$devices" :searchable="$searchable" />
    @endif
</div>
@if(!$active)
    <section class="panel empty">
        <x-icon name="device" />
        <h2>Belum ada akses perangkat</h2>
        <p>Hubungi admin untuk mendapatkan akses kebun.</p>
    </section>
@else
<section id="monitor" data-context="{{ $context }}" data-id="{{ $active->id }}" data-page="{{ $page }}" aria-label="{{ $title }}">
    @if($page === 'tabelhistori')
        <form id="filters" class="panel row">
            <label>Tanggal (WIB)<input name="date" type="date"></label>
            <label>Dari<input name="start_time" type="time"></label>
            <label>Sampai<input name="end_time" type="time"></label>
            <fieldset class="segments page-size">
                <legend>Baris per halaman</legend>
                @foreach([10,30,50,100] as $n)
                    <label><input type="radio" name="per_page" value="{{ $n }}" @checked($n===30)><span>{{ $n }}</span></label>
                @endforeach
            </fieldset>
            <button>Terapkan</button><button type="reset" class="quiet">Reset</button>
        </form>
    @endif
    <div class="notice">
        <p id="feedback" tabindex="-1">Memuat data…</p>
        <span role="status" class="sr-only" id="announcement"></span>
        <button id="retry" hidden>Coba lagi</button>
    </div>
    <div id="results" hidden inert>
        @if($page === 'tabelhistori')
            <section class="panel history">
                <div class="row export">
                    <div>
                        <h2>{{ $active->name }} · {{ $active->code }}</h2>
                        <p id="scope"></p>
                    </div>
                    <div class="actions">
                        <a id="xlsx" class="button quiet"><x-icon name="download" />Excel (XLSX)</a>
                        <a id="csv" class="button"><x-icon name="download" />CSV lengkap</a>
                    </div>
                </div>
                <p id="download" role="status"></p>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Hasil histori sensor">
                    <table><caption class="sr-only">Histori sensor {{ $active->name }}, terbaru lebih dahulu</caption><thead><tr id="headers"></tr></thead><tbody></tbody></table>
                </div>
                <div class="row pagination">
                    <button id="prev" class="quiet">Sebelumnya</button><span id="pages"></span><button id="next" class="quiet">Berikutnya</button>
                </div>
            </section>
        @else
            <div id="metrics" class="metrics"></div>
            @if($page === 'dashboard')
                <section class="panel trends">
                    <div class="row">
                        <div><h2><x-icon name="chart" />Tren sensor</h2><p id="range"></p></div>
                        <div class="trend-controls">
                            <fieldset id="chart-mode" class="segments">
                                <legend class="sr-only">Tampilan grafik</legend>
                                <label><input type="radio" name="trend" value="focus" checked><span>Fokus</span></label>
                                <label><input type="radio" name="trend" value="compare"><span>Bandingkan</span></label>
                            </fieldset>
                            <select aria-label="Parameter grafik" id="metric"></select>
                        </div>
                    </div>
                    <fieldset id="compare-fields" hidden>
                        <legend>Pilih minimal dua parameter. Skala tiap grafik berbeda.</legend>
                    </fieldset>
                    <div id="plots"></div>
                    <template id="trend-plot">
                        <figure>
                            <figcaption><span></span><strong></strong></figcaption>
                            <div class="plot"><canvas aria-describedby="range" role="img"></canvas></div>
                        </figure>
                    </template>
                </section>
            @else
                <section class="panel irrigation">
                    <img src="/image/siram.webp" width="118" height="107" alt="">
                    <h2>Laporan penyiraman</h2>
                    <p>ON dan OFF menunjukkan laporan relay terakhir. Aliran air dan kondisi pompa perlu diperiksa di kebun.</p>
                </section>
            @endif
            <p id="measured"></p>
        @endif
    </div>
</section>
@endif
@endsection
