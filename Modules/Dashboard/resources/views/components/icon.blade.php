@props(['name', 'class' => 'h-5 w-5'])

@php
    /**
     * Inline SVG icon set. We avoid pulling Heroicons / Lucide just for these
     * eight glyphs — keeping them inline removes a build-time dependency and
     * lets the icons inherit `currentColor` cleanly.
     */
    $icons = [
        'overview' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3.5 12.5 9 7l4 4 7-7M14 4h6v6"/>',
        'transactions' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 7h12M4 7l3-3M4 7l3 3M20 17H8m12 0-3-3m3 3-3 3"/>',
        'analytics' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 20h16M6 16V9m4 7V5m4 11v-4m4 4V11"/>',
        'categories' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 6.6 12 3l9 3.6L12 10.2 3 6.6Zm0 0v10.8L12 21l9-3.6V6.6M12 10.2V21"/>',
        'forecast' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 17.5 9 11l4 4 8-9M14 6h7v7"/>',
        'settings' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10.6 3.5h2.8l.5 2.4 2 .8 2-1.3 2 2-1.3 2 .8 2 2.4.5v2.8l-2.4.5-.8 2 1.3 2-2 2-2-1.3-2 .8-.5 2.4h-2.8l-.5-2.4-2-.8-2 1.3-2-2 1.3-2-.8-2L3 13.4v-2.8l2.4-.5.8-2L4.9 6.1l2-2 2 1.3 2-.8.5-2.4Z"/><circle cx="12" cy="12" r="2.6" stroke="currentColor" stroke-width="1.7"/>',
        'plus' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 5v14M5 12h14"/>',
        'arrow-up' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 14 6-6 6 6"/>',
        'arrow-down' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 10 6 6 6-6"/>',
        'close' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 6 12 12M18 6 6 18"/>',
        'trash' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 7h14M10 7V4.5h4V7m-7 0 .8 12.2A2 2 0 0 0 9.8 21h4.4a2 2 0 0 0 2-1.8L17 7"/>',
        'menu' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/>',
        'sun' => '<circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.7"/><path stroke="currentColor" stroke-linecap="round" stroke-width="1.7" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.4-6.4-1.4 1.4M6 18l-1.4 1.4m12.8 0L18 18M6 6 4.6 4.6"/>',
        'moon' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M20 14.4A8 8 0 1 1 9.6 4a6.5 6.5 0 0 0 10.4 10.4Z"/>',
        'spark' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 12h2l2-6 4 12 2-6h4"/>',
        'check' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 5 5L20 7"/>',
        'alert' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 9v4m0 3v.5M3.5 19h17L12 3.5 3.5 19Z"/>',
        'building' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16M5 21h14M9 7h2m-2 4h2m-2 4h2m4-8h2m-2 4h2m-2 4h2"/>',
        'tag' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="8" cy="9" r="1.6" fill="currentColor"/>',
        'send' => '<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4 12 16-8-6 16-2.5-6L4 12Z"/>',
        'search' => '<circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.7"/><path stroke="currentColor" stroke-linecap="round" stroke-width="1.7" d="m20 20-4-4"/>',
    ];
@endphp

<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }} aria-hidden="true">
    {!! $icons[$name] ?? $icons['overview'] !!}
</svg>
