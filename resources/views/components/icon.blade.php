@props(['name', 'class' => 'w-5 h-5'])
@php
$paths = [
    'home' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10',
    'leaf' => 'M5 21c0-9 5-15 15-16-1 10-7 15-16 15M5 21l7-7',
    'cow' => 'M4 8l3-3h10l3 3M6 8v8a2 2 0 002 2h8a2 2 0 002-2V8M9 13h.01M15 13h.01M10 16h4',
    'book' => 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2V5zm0 14a2 2 0 012-2h13',
    'beaker' => 'M9 3h6M10 3v6l-5 9a2 2 0 002 3h10a2 2 0 002-3l-5-9V3M7 15h10',
    'calc' => 'M6 3h12a1 1 0 011 1v16a1 1 0 01-1 1H6a1 1 0 01-1-1V4a1 1 0 011-1zm2 4h8M8 11h2m2 0h2m-6 4h2m2 0h2',
    'history' => 'M3 12a9 9 0 109-9 9 9 0 00-7 3.3M3 4v4h4M12 7v5l3 3',
    'compare' => 'M8 7h12M8 7l3-3M8 7l3 3M16 17H4m12 0l-3-3m3 3l-3 3',
    'users' => 'M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zm11 10v-2a4 4 0 00-3-3.9M16 2.1a4 4 0 010 7.8',
    'shield' => 'M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z',
    'list' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
    'plus' => 'M12 5v14M5 12h14',
    'check' => 'M5 13l4 4L19 7',
    'x' => 'M6 6l12 12M18 6L6 18',
    'alert' => 'M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z',
    'download' => 'M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2',
    'play' => 'M6 4l14 8-14 8V4z',
    'save' => 'M5 3h11l5 5v11a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2zm2 0v6h8V3M7 21v-7h10v7',
    'edit' => 'M4 20h4L19 9l-4-4L4 16v4zM13 7l4 4',
    'trash' => 'M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3',
    'refresh' => 'M4 4v6h6M20 20v-6h-6M5 10a8 8 0 0114-3M19 14a8 8 0 01-14 3',
    'menu' => 'M4 6h16M4 12h16M4 18h16',
    'logout' => 'M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3',
    'lock' => 'M6 11h12v10H6V11zm2 0V7a4 4 0 118 0v4',
    'unlock' => 'M6 11h12v10H6V11zm2 0V7a4 4 0 017.7-1.5',
    'sparkles' => 'M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z',
    'scale' => 'M12 3v18M5 7h14M5 7l-3 7a3 3 0 006 0L5 7zm14 0l-3 7a3 3 0 006 0l-3-7zM8 21h8',
    'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zm10 3a3 3 0 100-6 3 3 0 000 6z',
];
@endphp
<svg {{ $attributes->merge(['class' => $class]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? '' }}"/></svg>
