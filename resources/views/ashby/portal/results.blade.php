@php
    $C = $words['common'];
    $P = $C['portal'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
<x-site :title="$P['results']" :sub="$P['results']" here="results">
    <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $P['results'] }}</h1>
    <p class="soft mb-5">{{ $P['results_lead'] }}</p>
    @forelse ($rows as $r)
        <section class="card" data-test="results-year">
            @include('ashby.dials', ['now' => $r['now'], 'before' => $r['before'], 'mini' => false, 'title' => $t($words['results']['dials']['title_end'], ['year' => $r['through']])])
            <p class="mt-2"><a href="/play/{{ $r['year'] }}" class="underline">{{ $t($P['results_open'], ['year' => $r['year']]) }}</a></p>
        </section>
    @empty
        <p class="card soft" data-test="results-none">{{ $P['results_none'] }}</p>
    @endforelse
    <p class="soft mt-4 text-[14px]">@if ($replayOpen)<a href="/play/replay" class="underline">{{ $P['next']['replay_button'] }}</a>@else{{ $P['results_replay'] }}@endif</p>
</x-site>
