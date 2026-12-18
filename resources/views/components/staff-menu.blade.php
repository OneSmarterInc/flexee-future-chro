@php
    $id = $section['id'] ?? null;
    $icons = [
        'classes' => '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H11v17H5.5A2.5 2.5 0 0 0 3 22.5v-17zM21 5.5A2.5 2.5 0 0 0 18.5 3H13v17h5.5a2.5 2.5 0 0 1 2.5 2.5v-17z"/>',
        'start' => '<circle cx="12" cy="12" r="9"/><path d="M12 12V3M12 12l6.4 6.4"/>',
        'setup' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'roster' => '<circle cx="8" cy="9" r="3"/><circle cx="17" cy="10" r="2.5"/><path d="M2.5 19c.6-3 2.8-4.5 5.5-4.5s4.9 1.5 5.5 4.5M14.5 15c2.4-.3 4.5 1 5.5 3.5"/>',
        'run' => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5-6-3.5z"/>',
        'teach' => '<path d="M4 5h16v11H9l-5 4V5z"/><path d="M8 9h8M8 12h5"/>',
        'after' => '<path d="M5 4h14v16H5z"/><path d="M9 9h6M9 13h6M9 17h3"/>',
        'replay' => '<path d="M4 20V4M4 20h16"/><path d="M8 20v-6M12 20V9M16 20v-9M20 20V6"/>',
        'files' => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'help' => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 8h6M9 12h6"/>',
        'pages' => '<rect x="3" y="4" width="7" height="7" rx="1.5"/><rect x="14" y="4" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'admin' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'dashboard' => '<path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 9h8V3h-8z"/>',
        'archived' => '<path d="M3 5h18v4H3zM5 9v10h14V9M10 13h4"/>',
        'instructors' => '<path d="M2 9l10-5 10 5-10 5L2 9z"/><path d="M6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5"/>',
    ];
    $svg = fn (string $key): string => '<svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($icons[$key] ?? '').'</svg>';
    $label = 'px-2.5 pb-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-400';
    $sub = 'px-2.5 pb-0.5 pt-2 text-[10.5px] font-semibold uppercase tracking-[0.1em] text-accent/80';
    // The class's pages, in the order an instructor takes them (RW-D62), set out by what they are for.
    $groups = $id === null ? [] : [
        'prepare' => [
            'start' => '/faculty/'.$id,
            'setup' => '/faculty/'.$id.'/setup',
            'roster' => '/faculty/'.$id.'/roster',
        ],
        'run' => [
            'run' => '/faculty/'.$id.'/'.$section['run'],
            'teach' => '/faculty/'.$id.'/teach',
            'after' => '/faculty/'.$id.'/after',
        ],
        'results' => [
            'replay' => '/faculty/'.$id.'/replay',
        ],
    ];
@endphp
<nav aria-label="{{ $P['general'] }}" class="portal-menu" data-test="staff-menu">
    <p class="{{ $label }}">{{ $isAdmin ? $P['admin_group'] : $P['general'] }}</p>
    @if ($isAdmin)
        <a href="/admin/dashboard" @class(['portal-link', 'on' => $here === 'dashboard']) @if ($here === 'dashboard') aria-current="page" @endif data-test="nav-dashboard">{!! $svg('dashboard') !!}<span class="truncate">{{ $N['dashboard'] }}</span></a>
        <a href="/admin" @class(['portal-link', 'on' => $here === 'admin']) @if ($here === 'admin') aria-current="page" @endif data-test="nav-admin">{!! $svg('classes') !!}<span class="truncate">{{ $N['admin'] }}</span></a>
        <a href="/admin/archived" @class(['portal-link', 'on' => $here === 'archived']) @if ($here === 'archived') aria-current="page" @endif data-test="nav-archived">{!! $svg('archived') !!}<span class="truncate">{{ $N['archived'] }}</span></a>
        <a href="/admin/instructors" @class(['portal-link', 'on' => $here === 'instructors']) @if ($here === 'instructors') aria-current="page" @endif data-test="nav-instructors">{!! $svg('instructors') !!}<span class="truncate">{{ $N['instructors'] }}</span></a>
    @else
        <a href="/faculty/dashboard" @class(['portal-link', 'on' => $here === 'dashboard']) @if ($here === 'dashboard') aria-current="page" @endif data-test="nav-dashboard">{!! $svg('dashboard') !!}<span class="truncate">{{ $N['dashboard'] }}</span></a>
        <a href="/faculty" @class(['portal-link', 'on' => $here === 'classes']) @if ($here === 'classes') aria-current="page" @endif data-test="nav-classes">{!! $svg('classes') !!}<span class="truncate">{{ $N['classes'] }}</span></a>
    @endif
</nav>

@if ($section !== null)
    <section aria-label="{{ $P['this_class'] }}" class="portal-class" data-test="menu-class">
        <div class="border-b border-white/10 px-2.5 py-2">
            <a href="{{ $isAdmin ? '/admin' : '/faculty' }}" class="mb-1 block text-[12px] text-slate-300 no-underline hover:text-white" data-test="back-classes">← {{ $N['all_classes'] }}</a>
            <p class="text-[10.5px] font-semibold uppercase tracking-[0.12em] text-accent">{{ $P['this_class'] }}</p>
            <p class="mt-0.5 truncate text-[13.5px] font-semibold text-white" title="{{ $section['name'] }}" data-test="menu-class-name">{{ $section['name'] }}</p>
            @if (count($classes) > 1)
                <label class="mt-1.5 block text-[11px] text-slate-300">
                    <span class="sr-only">{{ $P['switch'] }}</span>
                    <select class="w-full rounded-md border border-white/20 bg-brand-deep px-2 py-1 text-[12.5px] text-white" aria-label="{{ $P['switch'] }}" x-data x-on:change="window.location = '/faculty/' + $event.target.value" data-test="class-switch">
                        @foreach ($classes as $c)
                            <option value="{{ $c['id'] }}" @selected($c['id'] === $id)>{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        </div>
        @foreach ($groups as $group => $items)
            <nav aria-label="{{ $P['groups'][$group] }}" class="flex flex-col gap-px px-1" data-test="menu-{{ $group }}">
                <p class="{{ $sub }}">{{ $P['groups'][$group] }}</p>
                @foreach ($items as $key => $href)
                    <a href="{{ $href }}" @class(['portal-link', 'on' => $here === $key]) @if ($here === $key) aria-current="page" @endif data-test="nav-{{ $key }}" title="{{ $N[$key] }}">{!! $svg($key) !!}<span class="truncate">{{ $N[$key] }}</span></a>
                @endforeach
            </nav>
        @endforeach
        <nav aria-label="{{ $P['groups']['files'] }}" class="flex flex-col gap-px px-1" data-test="menu-files">
            <p class="{{ $sub }}">{{ $P['groups']['files'] }}</p>
            <a href="/faculty/{{ $id }}/export/results.csv" class="portal-link" title="{{ $N['results'] }}">{!! $svg('files') !!}<span class="truncate">{{ $N['results'] }}</span></a>
            <a href="/faculty/{{ $id }}/export/gradebook.csv" class="portal-link" title="{{ $N['gradebook'] }}">{!! $svg('files') !!}<span class="truncate">{{ $N['gradebook'] }}</span></a>
        </nav>
    </section>
@endif

<nav aria-label="{{ $P['help_group'] }}" class="portal-menu border-t border-white/10" data-test="staff-help">
    <p class="{{ $label }}">{{ $P['help_group'] }}</p>
    <a href="/faculty/help" data-tour="manual" @class(['portal-link', 'on' => $here === 'help']) @if ($here === 'help') aria-current="page" @endif data-test="nav-help">{!! $svg('help') !!}<span class="truncate">{{ $N['help'] }}</span></a>
    <a href="/faculty/pages" @class(['portal-link', 'on' => $here === 'pages']) @if ($here === 'pages') aria-current="page" @endif data-test="nav-pages">{!! $svg('pages') !!}<span class="truncate">{{ $P['pages'] }}</span></a>
</nav>
