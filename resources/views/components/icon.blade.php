@props(['name'])
@php
    $paths = [
        'globe' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM2 12h20M12 2C6.5 7 6.5 17 12 22 17.5 17 17.5 7 12 2Z',
        'linkedin' => 'M5 9v11M5 4.5v.1M10.5 20V9m0 5a4.75 4.75 0 0 1 9.5 0v6',
        'mail' => 'M4 4.5h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-11a2 2 0 0 1 2-2ZM3 6l9 7 9-7',
        'up-right' => 'M5 19 19 5M6 5h13v13',
        'right' => 'M3 12h17m-7-7 7 7-7 7',
        'down' => 'M12 3v17m-7-7 7 7 7-7',
        'search' => 'M16 16l5 5M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0',
        'screen' => 'M3 4h18v13H3zM12 17v3m-4 0h8',
        'moon' => 'M21 13A9 9 0 1 1 11 3a7.7 7.7 0 0 0 10 10Z',
        'close' => 'M6 6l12 12M6 18 18 6',
        'check' => 'M4 12l5 5L20 6',
        'access' => 'M14 4a2 2 0 1 1-4 0 2 2 0 1 1 4 0ZM3 8l9 1 9-1M12 9v5l-5 8M12 14l5 8',
        'eye-closed' => 'M3 3l18 18M9.7 4.4Q16.1 2.6 22 12q-1.1 1.9-3 3.8M6.1 6.6Q3.8 8.5 2 12q7 11.2 15 5.4M10 10a3 3 0 0 0 4 4',
        'eye' => 'M2 12q10-16 20 0-10 16-20 0ZM15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'sun' => 'M17 12a5 5 0 1 1-10 0 5 5 0 1 1 10 0M12 1v2m0 18v2M1 12h2m18 0h2M4 4l1.5 1.5M18.5 18.5 20 20M4 20l1.5-1.5M18.5 5.5 20 4',
        'temp' => 'M9 14V5a3 3 0 016 0v9a5 5 0 11-6 0M12 9v9m6-12h3m-3 4h2',
        'pause' => 'M8 5v14M16 5v14',
        'play' => 'M6 4l13 8-13 8Z',
        'leaf' => 'M12 21v-8M12 16C3 16 3 11 3 7c6 0 9 3 9 9ZM12 12C12 5 16 3 21 3c0 6-2 9-9 9Z',
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'tabelhistori' => 'M3 4h18v16H3zM3 9h18M3 14h18M9 9v11',
        'statussiram' => 'M12 2Q4 11 5 15a7 7 0 0014 0Q20 11 12 2ZM9 14q0 2 2 3',
        'admin' => 'M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM9 12l2 2 4-5',
        'profile' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0ZM4 21v-2a8 6 0 0116 0v2',
        'login' => 'M14 4h6v16h-6M3 12h12m-5-5 5 5-5 5',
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
