@props(['name', 'class' => 'h-5 w-5'])
@php
    $paths = [
        'home'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l9-9 9 9M4.5 10.5V21a.75.75 0 0 0 .75.75H9.75v-6h4.5v6h4.5a.75.75 0 0 0 .75-.75V10.5"/>',
        'building' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M5.25 21V5.25A1.5 1.5 0 0 1 6.75 3.75h10.5a1.5 1.5 0 0 1 1.5 1.5V21M9 7.5h.008M9 11.25h.008M9 15h.008M15 7.5h.008M15 11.25h.008M15 15h.008M11.25 21v-3.75h1.5V21"/>',
        'flag'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 21V4.5m0 0h12.75L13.5 9l2.25 4.5H3"/>',
        'shield'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 5.25-9 9-9 9s-9-3.75-9-9V5.25l9-3 9 3V12z"/>',
        'plus'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>',
        'search'   => '<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/>',
        'sun'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25M18.364 5.636l-1.59 1.591M21 12h-2.25M18.364 18.364l-1.59-1.59M12 18.75V21M5.636 18.364l1.591-1.59M3 12h2.25M5.636 5.636l1.591 1.591M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/>',
        'menu'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>',
        'logout'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75"/>',
        'check'    => '<path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>',
        'x'        => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>',
        'arrow'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>',
        'briefcase'=> '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.6a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25v-4.6m16.5 0a2.25 2.25 0 0 0 .166-.84V8.4a2.25 2.25 0 0 0-2.25-2.25H5.834A2.25 2.25 0 0 0 3.584 8.4v4.91c0 .29.057.566.166.84m16.5 0a2.25 2.25 0 0 1-2.084 1.4H5.834a2.25 2.25 0 0 1-2.084-1.4m16.5 0c.305-.748.166-1.572-.371-2.137l-1.378-1.45M9 6.75V5.25A2.25 2.25 0 0 1 11.25 3h1.5A2.25 2.25 0 0 1 15 5.25v1.5"/>',
        'document' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25M9 16.5v.75m3-3v3M15 12v5.25M5.625 1.5H9a3.375 3.375 0 0 1 3.375 3.375v1.5A1.125 1.125 0 0 0 13.5 7.5h1.5a3.375 3.375 0 0 1 3.375 3.375V16.5a3 3 0 0 1-3 3H5.625a1.125 1.125 0 0 1-1.125-1.125V2.625A1.125 1.125 0 0 1 5.625 1.5Z"/>',
    ];
    $svg = $paths[$name] ?? $paths['arrow'];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
     stroke-width="1.6" stroke="currentColor" {{ $attributes->merge(['class' => $class]) }}>
    {!! $svg !!}
</svg>
