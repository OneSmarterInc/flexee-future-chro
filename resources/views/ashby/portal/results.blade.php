@php
    $C = $words['common'];
    $P = $C['portal'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $icon = fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
@endphp
<x-site :title="$P['results']" :sub="$P['results']" here="results">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $P['results'] }}</h1>
            <p class="soft">{{ $P['results_lead'] }}</p>
        </div>
        <x-page-guide key="results" :guide="$C['page_help']['pages']['results']" :labels="$C['page_help']['labels']" />
    </div>
    <div class="grid gap-4">
        @forelse ($rows as $r)
            <section class="card sec" data-test="results-year">
                <header class="sec-head">
                    <span class="sec-icon">{!! $icon('M3 3v18h18M7 15l4-4 3 3 5-6') !!}</span>
                    <div class="min-w-0 flex-1"><h2 class="text-lg font-bold">{{ $r['year'] }}<x-tip k="results_year" pack="common" /></h2></div>
                    <a href="/play/{{ $r['year'] }}" class="btn">{{ $t($P['results_open'], ['year' => $r['year']]) }}</a>
                </header>
                @include('ashby.dials', ['now' => $r['now'], 'before' => $r['before'], 'mini' => false, 'title' => $t($words['results']['dials']['title_end'], ['year' => $r['through']])])
            </section>
        @empty
            <p class="card soft" data-test="results-none">{{ $P['results_none'] }}</p>
        @endforelse
    </div>
    <p class="card soft mt-4 text-[14px]">@if ($replayOpen)<a href="/play/replay" class="btn btn-main">{{ $P['next']['replay_button'] }}</a>@else{{ $P['results_replay'] }}@endif</p>
</x-site>
