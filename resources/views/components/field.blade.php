@props(['name','label','type'=>'text','value'=>'','auto'=>'off','required'=>true])
@if($type==='password')<div class="password-entry">@endif
<label>{{ $label }}
    <input type="{{ $type }}" name="{{ $name }}" autocomplete="{{ $auto }}"
        @if($type !== 'password') value="{{ old($name, $value) }}" @endif
        @required($required) {{ $attributes }}>
</label>
@if($type==='password')
    <button class="reveal-key" type="button" aria-label="Tampilkan {{ strtolower($label) }}" aria-pressed="false" hidden><span class="eye-open"><x-icon name="eye" /></span><span class="eye-closed"><x-icon name="eye-closed" /></span></button>
</div>
@endif
