@props(['name','label','type'=>'text','value'=>'','auto'=>'off','required'=>true])
<label>{{ $label }}
    <input type="{{ $type }}" name="{{ $name }}" autocomplete="{{ $auto }}"
        @if($type !== 'password') value="{{ old($name, $value) }}" @endif
        @required($required) {{ $attributes }}>
</label>
