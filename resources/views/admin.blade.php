@extends('layouts.base')
@section('title', 'Kelola perangkat')
@section('content')
<div class="garden-title"><p class="eyebrow">Administrasi</p><h1>Kelola perangkat</h1></div>
<div class="grid-cards">
    <form class="stack panel" method="post" action="{{ route('devices.store') }}">@csrf
        <h2><x-icon name="device" /> Perangkat baru</h2>
        <x-field name="code" label="Kode MQTT" placeholder="plot-a" maxlength="48" />
        <x-field name="name" label="Nama perangkat" maxlength="100" />
        <button>Tambahkan</button>
    </form>
    <form class="stack panel" method="get">
        <h2><x-icon name="profile" /> Akses pengguna</h2>
        <x-field name="username" label="Nama pengguna" :value="request('username')" />
        <button>Cari akun</button>
        @if(request('username') && !$member)<p>Akun tidak ditemukan.</p>@endif
    </form>
</div>
<section class="panel">
    <h2>{{ $member ? 'Akses untuk '.$member->username : 'Daftar perangkat' }}</h2>
    @forelse($devices as $device)
        <div class="row item"><span>#{{ $device->id }} · {{ $device->name }} ({{ $device->code }})</span>
            @if($member)
                @php($revoke = in_array($device->id, $granted))
                @if($member->hasVerifiedEmail() || $revoke)
                <form method="post" action="{{ route('devices.access', [$device,$member]) }}">
                    @csrf @method($revoke ? 'DELETE' : 'PUT')
                    <button class="{{ $revoke ? 'danger' : '' }}">{{ $revoke ? 'Cabut' : 'Berikan' }} akses</button>
                </form>
                @else <span>Menunggu verifikasi</span> @endif
            @endif
        </div>
    @empty <p>Belum ada perangkat.</p> @endforelse
    {{ $devices->links() }}
</section>
<section class="panel">
    <h2>20 aktivitas terakhir (UTC)</h2>
    @forelse($events as $event)
        <p class="item audit">{{ $event->created_at }} · #{{ $event->actor_id }} · {{ $event->action }} · Akun {{ $event->user_id ?? '–' }} · Perangkat {{ $event->device_id ?? '–' }}</p>
    @empty <p>Belum ada aktivitas.</p> @endforelse
</section>
@endsection
