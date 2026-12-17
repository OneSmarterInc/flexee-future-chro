@php
    $C = $words['common'];
    $P = $C['portal'];
    $D = $P['dash'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $seatText = $team['seats'] !== [] ? \App\Ashby\Game\Seats::label($team['seats'], $C['seats'], $C['seats_all'], $C['seats_none']) : $C['seats_none'];
    $done = count(array_filter($timeline, fn ($y) => $y['confirmed']));
    $total = count($timeline);
    $openYear = collect($timeline)->first(fn ($y) => $y['open'] && ! $y['confirmed']);
    $icon = fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    $I = [
        'year' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM10 8.5v7l6-3.5z',
        'done' => 'M20 6 9 17l-5-5',
        'roles' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
        'closes' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2',
        'classes' => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5',
        'upcoming' => 'M3 5h18v16H3zM16 3v4M8 3v4M3 10h18',
        'next' => 'M5 12h14M13 6l6 6-6 6',
    ];
    $tiles = [
        ['year', $D['tiles']['year'], $openYear ? (string) $openYear['year'] : ($done === $total ? $D['tiles']['year_done'] : $D['tiles']['year_none']), $openYear !== null || $done === $total],
        ['done', $D['tiles']['done'], $t($D['tiles']['done_value'], ['done' => $done, 'total' => $total]), $done > 0],
        ['roles', $D['tiles']['roles'], $seatText, $team['seats'] !== []],
        ['closes', $D['tiles']['closes'], $openYear ? ($openYear['closes'] ?? $D['tiles']['closes_none']) : $D['tiles']['closes_wait'], $openYear !== null],
    ];
@endphp
<x-site :title="$D['title']" :sub="$D['title']" here="home">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $D['title'] }}</h1>
            <p class="soft">{{ $D['lead'] }}</p>
        </div>
        <x-page-guide key="home" :guide="$words['common']['page_help']['pages']['home']" :labels="$words['common']['page_help']['labels']" />
    </div>

    <div class="mb-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-4" data-test="home-tiles">
        @foreach ($tiles as [$k, $label, $value, $ok])
            <div class="sum-tile hover:border-[#e3e7ea]">
                <span @class(['sum-icon', 'is-ok' => $ok])>{!! $icon($I[$k]) !!}</span>
                <span class="min-w-0">
                    <span class="block text-[12px] font-semibold tracking-wide text-[#5b6770] uppercase">{{ $label }}</span>
                    <span class="block truncate text-[14px] font-semibold" title="{{ $value }}">{{ $value }}</span>
                </span>
            </div>
        @endforeach
    </div>

    <div class="grid items-stretch gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <section class="card sec my-0 border-l-4 border-l-accent" data-test="home-next">
            <header class="sec-head">
                <span class="sec-icon">{!! $icon($I['next']) !!}</span>
                <div class="min-w-0 flex-1"><h2 class="text-lg font-bold">{{ $P['next_title'] }}<x-tip k="home_next" pack="common" /></h2></div>
            </header>
            @if ($next['kind'] === 'decide')
                <p class="mb-1 text-base font-semibold text-brand">{{ $t($P['next']['decide'], ['year' => $next['year']]) }}</p>
                @if ($openYear && $openYear['closes'])
                    <p class="soft mb-3 text-[13px]">{{ $t($D['closes'], ['time' => $openYear['closes']]) }}</p>
                @else
                    <div class="mb-3"></div>
                @endif
                <a href="/play/{{ $next['year'] }}" class="btn btn-main" data-test="home-go">{{ $t($P['next']['decide_button'], ['year' => $next['year']]) }}</a>
            @elseif ($next['kind'] === 'wait')
                <p class="text-base font-semibold text-brand">{{ $next['time'] !== null ? $t($P['next']['wait_at'], ['year' => $next['year'], 'time' => $next['time']]) : $t($P['next']['wait'], ['year' => $next['year']]) }}</p>
            @else
                <p class="mb-3 text-base font-semibold text-brand">{{ $P['next']['replay'] }}</p>
                <a href="/play/replay" class="btn btn-main" data-test="home-go">{{ $P['next']['replay_button'] }}</a>
            @endif
        </section>
        <section class="card sec my-0" data-test="home-team">
            <header class="sec-head">
                <span class="sec-icon">{!! $icon($I['roles']) !!}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-bold">{{ $team['name'] }}</h2>
                    <p class="soft text-[13px]">{{ $team['class'] }}</p>
                </div>
            </header>
            <p class="text-sm"><b>{{ $P['team_roles'] }}:</b> {{ $seatText }}</p>
            <div class="mt-2 flex flex-wrap gap-1.5" aria-label="{{ $P['team_people'] }}">
                <span class="sr-only">{{ $P['team_people'] }}:</span>
                @foreach ($team['members'] as $name)
                    <span class="seat-chip cursor-default"><span class="avatar size-5 text-[10px]">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>{{ $name }}</span>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card sec mt-4" data-test="home-classes">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($I['classes']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold">{{ $D['classes_title'] }}<x-tip k="home_classes" pack="common" /></h2>
                <p class="soft text-[13px]">{{ $D['classes_lead'] }}</p>
            </div>
        </header>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($classes as $c)
                <article @class(['rounded-lg border p-3', 'border-accent bg-[#f6fbf8]' => $c['current'], 'border-[#e3e7ea] bg-white' => ! $c['current']]) data-test="home-class">
                    <p class="text-[15px] font-bold">{{ $c['class'] }}</p>
                    <p class="soft text-[13px]">{{ $c['team'] }}</p>
                    <p class="mt-2 text-[14px] font-semibold text-brand">{{ $t($D['class_state'][$c['state']], ['year' => $c['year']]) }}</p>
                    <div class="mt-2 flex items-center gap-2 text-[12.5px]">
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-[#e3e7ea]" aria-hidden="true"><span class="block h-full rounded-full bg-accent" style="width: {{ $c['total'] ? round(100 * $c['done'] / $c['total']) : 0 }}%"></span></span>
                        <span class="soft">{{ $t($D['progress'], ['done' => $c['done'], 'total' => $c['total']]) }}</span>
                    </div>
                    @if ($c['current'])
                        <a href="/play" class="btn mt-3 min-h-8 px-2.5 py-1 text-[13px]">{{ $D['class_go'] }}</a>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <section class="card sec mt-4" aria-labelledby="years-title">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($I['upcoming']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 id="years-title" class="text-lg font-bold">{{ $D['upcoming_title'] }}<x-tip k="home_upcoming" pack="common" /></h2>
                <p class="soft text-[13px]">{{ $D['upcoming_lead'] }}</p>
            </div>
        </header>
        <ol class="timeline" data-test="years-card">
            @foreach ($timeline as $y)
                @php($state = $y['confirmed'] ? 'confirmed' : ($y['open'] ? 'open' : 'waiting'))
                <li @class(['timeline-item', 'is-done' => $state === 'confirmed', 'is-open' => $state === 'open']) data-test="year-tile">
                    <span class="timeline-dot" aria-hidden="true">{{ $state === 'confirmed' ? '✓' : '' }}</span>
                    <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <b class="text-lg text-brand">{{ $y['year'] }}</b>
                                <span @class(['pill', 'pill-done' => $state === 'confirmed', 'bg-accent font-semibold text-white' => $state === 'open'])>{{ $P['year_state'][$state] }}</span>
                            </p>
                            <p class="soft text-[13px]">
                                @if ($state === 'confirmed')
                                    {{ $D['confirmed_note'] }}
                                @elseif ($state === 'open')
                                    {{ $D['open_note'] }} {{ $y['closes'] ? $t($D['closes'], ['time' => $y['closes']]) : $D['closes_hand'] }}.
                                @else
                                    {{ $y['opens'] ? $t($D['opens'], ['time' => $y['opens']]) : $D['opens_hand'] }}.
                                @endif
                            </p>
                        </div>
                        @if ($state !== 'waiting')
                            <a href="/play/{{ $y['year'] }}" @class(['btn min-h-8 px-2.5 py-1 text-[13px]', 'btn-main' => $state === 'open'])>{{ $t($P['next']['decide_button'], ['year' => $y['year']]) }}</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="card mt-4" data-test="home-latest">
        @if ($latest !== null)
            @include('ashby.dials', ['now' => $latest['now'], 'before' => $latest['before'], 'mini' => false, 'title' => $t($words['results']['dials']['title_end'], ['year' => $latest['now']['year']])])
            <p class="mt-2"><a href="/results" class="underline">{{ $P['results'] }}</a></p>
        @else
            <p class="soft">{{ $P['latest_none'] }}</p>
        @endif
    </section>
</x-site>
