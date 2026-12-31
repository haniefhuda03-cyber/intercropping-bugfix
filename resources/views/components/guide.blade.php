@props(['steps'=>false,'items'])
<div class="showcase {{ $steps ? 'steps' : 'features' }}">
    <div class="switches" hidden aria-label="{{ $steps ? 'Tahapan pemantauan' : 'Fitur pemantauan' }}">
        @foreach($items as $item)
            <button type="button" class="feature-tab" id="tab-{{ $item[0] }}">
                @if($steps)<span>{{ $loop->iteration }}</span>@else<x-icon :name="$item[4]"/>@endif
                {{ $item[1] }}
            </button>
        @endforeach
    </div>
    @foreach($items as [$key,$name,$title,$text,$icon,$route])
        <div id="view-{{ $key }}" class="spread">
            <div class="spread-copy">
                <h3>{{ $title }}</h3>
                <p>{{ $text }}</p>
                @if($route)
                    <a class="button" href="{{ route($route) }}">Buka {{ strtolower($name) }} <x-icon name="up-right" /></a>
                @else
                    <span class="step-note"><x-icon :name="$icon" /> Langkah {{ $loop->iteration }} dari {{ count($items) }}</span>
                @endif
            </div>
            <div class="plate" aria-hidden="true">
                @if($steps)
                    <x-flow-art :phase="$loop->iteration" />
                @else
                    <img src="/image/{{ $key }}.webp" loading="lazy" width="480" height="474" alt="">
                @endif
            </div>
        </div>
    @endforeach
</div>
