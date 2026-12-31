@props(['phase'])
<svg viewBox="0 0 340 204" fill="none" stroke="#183f30" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">
    <circle cx="170" cy="102" r="96" stroke-dasharray="3 8" opacity=".24"/>
    <ellipse cx="174" cy="178" rx="126" ry="10" fill="#183f30" opacity=".12" stroke="none"/>
    @if($phase === 1)
        <g class="sun-rays"><circle cx="100" cy="54" r="24" fill="#ffcd57"/><path d="M100 16v7m0 62v7M62 54h7m62 0h7M73 27l5 5m44 44 5 5M73 81l5-5m44-44 5-5"/></g>
        <path d="M53 172q18-42 71-31 54-19 110 4 38 1 51 27Z" fill="#95bd69"/>
        <path d="M119 168v-40q-36 0-39-25 39-1 39 25 1-32 32-32-2 32-32 32" fill="#518752"/>
        <path d="M201 169V51h8v118" fill="#fffef7"/>
        <rect x="176" y="75" width="58" height="47" rx="7" fill="#fffef7"/>
        <rect x="184" y="86" width="42" height="23" rx="3" fill="#427662"/>
        <path d="M183 54h44v-8h-44zm9-8a13 13 0 0 1 26 0" fill="#fffef7"/>
        <path class="signal" d="M144 47h30M237 50q22 7 0 16m10-25q35 16 0 34"/>
    @elseif($phase === 2)
        <path d="M105 85a22 22 0 1 1 4-44q20-57 66-18a31 31 0 0 1 49 26q40 4 16 36Z" fill="#fffef7"/>
        <path class="signal" d="M65 127V65h27m63 36v42h52M246 62h35v51"/>
        <rect x="40" y="125" width="54" height="44" rx="7" fill="#ffcc64"/>
        <path d="M52 137h30v17H52Z" fill="#ffffec"/>
        <path d="M212 118v46c0 21 92 21 92 0v-46" fill="#6e9c78"/>
        <ellipse cx="258" cy="118" rx="46" ry="14" fill="#d8f1bf"/>
        <path d="M212 140c0 21 92 21 92 0"/>
        <text x="164" y="63" text-anchor="middle" fill="#183f30" font-weight="700" font-size="20" stroke="none">MQTT</text>
    @else
        <path d="M155 140l-5 33h40l-5-33m-48 34h66" fill="#fffef7"/>
        <rect x="53" y="24" width="234" height="125" rx="10" fill="#fffef7"/>
        <path d="M54 47h233m-219-12h2m9 0h2m10 0h2"/>
        <path d="M78 125V69m0 56h186"/>
        <path d="M89 105l26-16 34 10 31-24 33 13 43-25v53H89Z" fill="#aad693" stroke="none"/>
        <path class="signal" d="M89 105l26-16 34 10 31-24 33 13 43-25"/>
        <circle cx="256" cy="63" r="7" fill="#ffcc64"/>
    @endif
</svg>
