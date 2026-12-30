@props(['name'])
@php
    $paths = [
        'leaf' => 'M12 21v-8M12 16C3 16 3 11 3 7c6 0 9 3 9 9ZM12 12C12 5 16 3 21 3c0 6-2 9-9 9Z',
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'tabelhistori' => 'M3 4h18v16H3zM3 9h18M3 14h18M9 9v11',
        'statussiram' => 'M12 2Q4 11 5 15a7 7 0 0014 0Q20 11 12 2ZM9 14q0 2 2 3',
        'admin' => 'M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM9 12l2 2 4-5',
        'profile' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0ZM4 21v-2a8 6 0 0116 0v2',
        'logout' => 'M10 4H4v16h6M9 12h12M16 7l5 5-5 5',
        'theme' => 'M21 12a9 9 0 11-18 0 9 9 0 0118 0ZM12 3v18M15 4v16M18 6v12',
        'download' => 'M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4',
        'chart' => 'M3 4v16h18M6 14l5-5 4 3 6-8',
        'device' => 'M3 8q9-8 18 0M6 12q6-6 12 0M9 16q3-3 6 0M12 20h.01',
    ];
@endphp
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ $paths[$name] }}"/>
</svg>
