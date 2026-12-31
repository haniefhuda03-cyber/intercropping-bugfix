@props(['active', 'devices', 'searchable'])
<form method="get" class="picker">
    @if($searchable)
        <div class="lookup">
            <label for="search">Perangkat</label>
            <input id="search" role="combobox" aria-expanded="false" aria-controls="choices"
                aria-autocomplete="list" autocomplete="off" maxlength="100" placeholder="Cari nama atau kode"
                value="{{ $active->name }} · {{ $active->code }}">
            <input type="hidden" name="device_id" value="{{ $active->id }}">
            <ul id="choices" role="listbox" aria-label="Hasil pencarian" hidden></ul>
            <span id="hint" role="status"></span>
        </div>
    @elseif($devices->count() >= 2 && $devices->count() <= 5 && $devices->every(fn ($d) => mb_strlen($d->name) <= 24))
        <fieldset class="segments plots">
            <legend>Perangkat</legend>
            @foreach($devices as $device)
                <label>
                    <input type="radio" name="device_id" value="{{ $device->id }}" @checked($device->is($active))>
                    <span>{{ $device->name }} <small>{{ $device->code }}</small></span>
                </label>
            @endforeach
        </fieldset>
    @else
        <label>Perangkat
            <select name="device_id">
                @foreach($devices as $device)
                    <option value="{{ $device->id }}" @selected($device->is($active))>{{ $device->name }} · {{ $device->code }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <button>Tampilkan</button>
</form>
