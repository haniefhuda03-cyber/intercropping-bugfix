<dialog id="preferences" aria-labelledby="settings-title">
    <div class="settings-title">
        <h2 id="settings-title">Aksesibilitas</h2>
        <form method="dialog"><button class="quiet" aria-label="Tutup"><x-icon name="close" /></button></form>
    </div>
    <p>Tema</p>
    <div id="theme-slot"></div>
    <fieldset class="segments">
        <legend>Ukuran teks</legend>
        @foreach([100,115,130] as $size)
            <label><input type="radio" name="size" value="{{ $size }}" @checked($size===100)><span>{{ $size }}%</span></label>
        @endforeach
    </fieldset>
    @foreach(['contrast'=>'Kontras tinggi','links'=>'Garis bawah tautan','motion'=>'Kurangi gerakan','native'=>'Kursor sistem','bars'=>'Tampilkan bilah gulir'] as $name=>$label)
        <label class="setting">{{ $label }}<input type="checkbox" name="{{ $name }}" role="switch"></label>
    @endforeach
    <p class="system-motion" hidden>Gerakan sudah dikurangi oleh sistem perangkat.</p>
    <div class="settings-actions">
        <button type="button" id="restore" class="quiet">Atur ulang</button>
        <form method="dialog"><button>Selesai <x-icon name="check" /></button></form>
    </div>
</dialog>
