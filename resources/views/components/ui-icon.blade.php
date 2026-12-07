@props(['name'])
@php
    $paths = [
        'home'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'cup'=>'M7 3h10v6a5 5 0 0 1-10 0z M7 5H3v2a4 4 0 0 0 5 4 M17 5h4v2a4 4 0 0 1-5 4 M12 14v5 M8 21h8',
        'units'=>'M3 21h18 M5 21V7l9-4v18 M14 10h5v11 M8 9h2 M8 13h2 M8 17h2',
        'users'=>'M16 21v-2a5 5 0 0 0-5-5H8a5 5 0 0 0-5 5v2 M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M17 4a4 4 0 0 1 0 7 M18 15a5 5 0 0 1 3 5',
        'allocate'=>'M9 3h6v5H9z M12 8v5 M5 16v-3h14v3 M2 16h6v5H2z M16 16h6v5h-6z',
        'chart'=>'M4 3v18h17 M8 16v-5 M13 16V6 M18 16v-8',
        'log'=>'M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6z M9 8h7 M9 12h7 M9 16h5',
        'settings'=>'M3 6h9m4 0h5 M3 12h3m4 0h11 M3 18h11m4 0h3 M12 4h4v4h-4z M6 10h4v4H6z M14 16h4v4h-4z',
        'menu'=>'M3 6h18 M3 12h18 M3 18h18',
        'file'=>'M5 3h9l5 5v13H5z M14 3v6h5 M8 13h8 M8 17h5',
        'check'=>'M21 11v1a9 9 0 1 1-5.5-8.3 M9 10l3 3 9-9',
        'arrow'=>'M4 12h15 M14 7l5 5-5 5',
        'logout'=>'M10 4H4v16h6 M9 12h12 M17 8l4 4-4 4',
    ];
@endphp
<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->class('nav-icon') }}><path d="{{ $paths[$name] }}"/></svg>
