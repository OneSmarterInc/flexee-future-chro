@props(['here' => ''])
{{-- The participant's left menu, in the dark column of the frame: the pages every participant has, the accent-edged
     block for the team with This year, and Help. The year page puts its five steps under This year, in the slot. --}}
@php
    $W = app(\App\Ashby\Content\ContentPack::class)->file('common')['portal'];
    $me = auth()->user();
    $team = $me?->teams()->with('section')->orderBy('teams.id')->first();
    $replayOpen = $team !== null && count(app(\App\Ashby\Game\PlayState::class)->confirmedYears($team)) >= count($team->section->years());
    $icons = [
        'home' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'year' => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5-6-3.5z"/>',
        'results' => '<path d="M4 20V4M4 20h16"/><path d="M8 20v-6M12 20V9M16 20v-9M20 20V6"/>',
        'readings' => '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H11v17H5.5A2.5 2.5 0 0 0 3 22.5v-17zM21 5.5A2.5 2.5 0 0 0 18.5 3H13v17h5.5a2.5 2.5 0 0 1 2.5 2.5v-17z"/>',
        'replay' => '<path d="M4 12a8 8 0 1 0 2.3-5.7"/><path d="M4 4v4h4"/>',
        'about' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
        'guide' => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 8h6M9 12h6"/>',
        'pages' => '<rect x="3" y="4" width="7" height="7" rx="1.5"/><rect x="14" y="4" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    ];
    $svg = fn (string $key): string => '<svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($icons[$key] ?? '').'</svg>';
    $label = 'px-2.5 pb-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-400';
    $teamItems = array_filter([
        'year' => '/play',
        'results' => '/results',
        'readings' => '/play/readings',
        'replay' => $replayOpen ? '/play/replay' : null,
    ]);
@endphp
<nav aria-label="{{ $W['menu'] }}" class="portal-menu" data-test="participant-menu">
    <p class="{{ $label }}">{{ $W['general'] }}</p>
    <a href="/home" @class(['portal-link', 'on' => $here === 'home']) @if ($here === 'home') aria-current="page" @endif data-test="nav-home">{!! $svg('home') !!}<span class="truncate">{{ $W['home'] }}</span></a>
    @if ($team !== null)
        @foreach (array_diff_key($teamItems, ['year' => true]) as $key => $href)
            <a href="{{ $href }}" @class(['portal-link', 'on' => $here === $key]) @if ($here === $key) aria-current="page" @endif data-test="nav-{{ $key }}">{!! $svg($key) !!}<span class="truncate">{{ $W[$key] }}</span></a>
        @endforeach
    @endif
</nav>
@if ($team !== null)
    {{-- Your team, then this year's five steps under it. Each page sits in one place, so the menu reads top to bottom. --}}
    <section aria-label="{{ $W['your_team'] }}" class="portal-class" data-test="menu-team">
        <div class="border-b border-white/10 px-2.5 py-2">
            <p class="text-[10.5px] font-semibold tracking-[0.12em] text-accent uppercase">{{ $W['your_team'] }}</p>
            <p class="mt-0.5 truncate text-[13.5px] font-semibold text-white" title="{{ $team->name }} · {{ $team->section->name }}" data-test="menu-team-name">{{ $team->name }}</p>
            <p class="truncate text-[12px] text-slate-300">{{ $team->section->name }}</p>
        </div>
        <nav aria-label="{{ $W['year'] }}" class="flex flex-col gap-px px-1 pt-1.5">
            <a href="/play" @class(['portal-link', 'on' => $here === 'year' && trim((string) $slot) === '']) @if ($here === 'year') aria-current="page" @endif data-test="nav-year">{!! $svg('year') !!}<span class="truncate">{{ $W['year'] }}</span></a>
            @if (trim((string) $slot) !== '')
                {{ $slot }}
            @endif
        </nav>
    </section>
@endif
<nav aria-label="{{ $W['help_group'] }}" class="portal-menu border-t border-white/10" data-test="participant-help">
    <p class="{{ $label }}">{{ $W['help_group'] }}</p>
    @foreach (['about' => '/help/about', 'guide' => '/help', 'pages' => '/help/pages'] as $key => $href)
        <a href="{{ $href }}" @class(['portal-link', 'on' => $here === $key]) @if ($here === $key) aria-current="page" @endif data-test="nav-{{ $key }}">{!! $svg($key) !!}<span class="truncate">{{ $W[$key] }}</span></a>
    @endforeach
</nav>
