<div class="appearance">
    <div id="theme-dock">
        <fieldset class="segments" id="theme">
            <legend class="sr-only">Tema</legend>
            @foreach(['light'=>['sun','Terang'], 'system'=>['screen','Sistem'], 'dark'=>['moon','Gelap']] as $value=>[$icon,$label])
                <label title="{{ $label }}">
                    <input type="radio" name="theme" value="{{ $value }}" @checked($value==='system')>
                    <span><x-icon :name="$icon" /><span>{{ $label }}</span></span>
                </label>
            @endforeach
        </fieldset>
    </div>
    <button type="button" id="access" class="quiet" aria-haspopup="dialog" aria-controls="preferences" aria-label="Aksesibilitas" title="Aksesibilitas">
        <x-icon name="access" /><span>Aksesibilitas</span>
    </button>
</div>
