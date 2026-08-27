{{-- Inline SVG icons, so there is no icon font or CDN to depend on. Each is a 24x24
     stroke icon that inherits the surrounding text colour via currentColor. --}}
@props(['name', 'class' => 'h-[18px] w-[18px]'])

@php
    $paths = match ($name) {
        'notes' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>',
        'new' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'import' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/>',
        'tags' => '<path d="M12.6 2.7a1 1 0 0 0-.7-.3H4a2 2 0 0 0-2 2v7.9a1 1 0 0 0 .3.7l8.4 8.4a2 2 0 0 0 2.8 0l7.2-7.2a2 2 0 0 0 0-2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'export' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.3 17.7-1.4 1.4"/><path d="m19.1 4.9-1.4 1.4"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'collapse' => '<path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/>',
        'menu' => '<path d="M3 12h18"/><path d="M3 6h18"/><path d="M3 18h18"/>',
        'close' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        default => '',
    };
@endphp

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true">{!! $paths !!}</svg>
