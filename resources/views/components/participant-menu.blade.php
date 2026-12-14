@props(['here' => ''])
{{-- The participant's left menu, in the navy column of the frame. --}}
@php
    $W = app(\App\Ashby\Content\ContentPack::class)->file('common')['portal'];
    $icons = [
        'year' => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5-6-3.5z"/>',
        'readings' => '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H11v17H5.5A2.5 2.5 0 0 0 3 22.5v-17zM21 5.5A2.5 2.5 0 0 0 18.5 3H13v17h5.5a2.5 2.5 0 0 1 2.5 2.5v-17z"/>',
        'guide' => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 8h6M9 12h6"/>',
    ];
    $svg = fn (string $key): string => '<svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($icons[$key] ?? '').'</svg>';
    $label = 'px-2.5 pb-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-400';
    $items = ['year' => '/play', 'readings' => '/play/readings'];
@endphp
<nav aria-label="{{ $W['menu'] }}" class="portal-menu" data-test="participant-menu">
    <p class="{{ $label }}">{{ $W['general'] }}</p>
    @foreach ($items as $key => $href)
        <a href="{{ $href }}" @class(['portal-link', 'on' => $here === $key]) @if ($here === $key) aria-current="page" @endif data-test="nav-{{ $key }}">{!! $svg($key) !!}<span class="truncate">{{ $W[$key] }}</span></a>
    @endforeach
    {{ $slot }}
</nav>
<nav aria-label="{{ $W['help_group'] }}" class="portal-menu border-t border-white/10" data-test="participant-help">
    <p class="{{ $label }}">{{ $W['help_group'] }}</p>
    <a href="/help" @class(['portal-link', 'on' => $here === 'guide']) @if ($here === 'guide') aria-current="page" @endif data-test="nav-guide">{!! $svg('guide') !!}<span class="truncate">{{ $W['guide'] }}</span></a>
</nav>
