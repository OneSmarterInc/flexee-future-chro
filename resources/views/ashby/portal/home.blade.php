@php
    $C = $words['common'];
    $P = $C['portal'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $seatText = $team['seats'] !== [] ? \App\Ashby\Game\Seats::label($team['seats'], $C['seats'], $C['seats_all'], $C['seats_none']) : $C['seats_none'];
@endphp
<x-site :title="$P['home']" :sub="$P['home']" here="home">
    <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $P['home'] }}</h1>
    <p class="soft mb-4">{{ $P['home_lead'] }}</p>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <section class="card my-0 border-l-4 border-l-accent" data-test="home-next">
            <h2 class="mb-1 text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $P['next_title'] }}</h2>
            @if ($next['kind'] === 'decide')
                <p class="mb-3 text-base font-semibold text-brand">{{ $t($P['next']['decide'], ['year' => $next['year']]) }}</p>
                <a href="/play/{{ $next['year'] }}" class="btn btn-main" data-test="home-go">{{ $t($P['next']['decide_button'], ['year' => $next['year']]) }}</a>
            @elseif ($next['kind'] === 'wait')
                <p class="text-base font-semibold text-brand">{{ $next['time'] !== null ? $t($P['next']['wait_at'], ['year' => $next['year'], 'time' => $next['time']]) : $t($P['next']['wait'], ['year' => $next['year']]) }}</p>
            @else
                <p class="mb-3 text-base font-semibold text-brand">{{ $P['next']['replay'] }}</p>
                <a href="/play/replay" class="btn btn-main" data-test="home-go">{{ $P['next']['replay_button'] }}</a>
            @endif
        </section>
        <section class="card my-0" data-test="home-team">
            <h2 class="mb-1 text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $P['your_team'] }}</h2>
            <p class="text-lg font-bold text-brand">{{ $team['name'] }}</p>
            <p class="soft text-[13px]">{{ $team['class'] }}</p>
            <p class="mt-2 text-sm"><b>{{ $P['team_roles'] }}:</b> {{ $seatText }}</p>
            <p class="mt-1 text-sm"><b>{{ $P['team_people'] }}:</b> {{ implode(', ', $team['members']) }}</p>
        </section>
    </div>

    <section class="card mt-4" aria-labelledby="years-title">
        <h2 id="years-title" class="mb-0.5 text-base font-bold">{{ $P['years_title'] }}</h2>
        <p class="soft mb-3 text-[13.5px]">{{ $P['years_lead'] }}</p>
        @include('ashby.portal._years', ['years' => $years, 'P' => $P])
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
