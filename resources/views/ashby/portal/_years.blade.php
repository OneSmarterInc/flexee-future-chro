{{-- Your years: one tile for each decision year, as the Marketing portal's twelve-quarters card. --}}
@php($pill = ['confirmed' => 'bg-emerald-100 text-emerald-900', 'open' => 'bg-accent text-brand', 'waiting' => 'bg-slate-100 text-slate-600'])
<ol class="grid gap-2 [grid-template-columns:repeat(auto-fill,minmax(112px,1fr))]" data-test="years-card">
    @foreach ($years as $y)
        @php($state = $y['confirmed'] ? 'confirmed' : ($y['open'] ? 'open' : 'waiting'))
        <li>
            @if ($state === 'waiting')
                <span class="flex h-full flex-col gap-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-500" data-test="year-tile">
                    <b class="text-lg">{{ $y['year'] }}</b>
                    <span class="self-start rounded-full px-2 py-0.5 text-[11.5px] font-semibold {{ $pill[$state] }}">{{ $P['year_state'][$state] }}</span>
                </span>
            @else
                <a href="/play/{{ $y['year'] }}" @class(['flex h-full flex-col gap-1 rounded-lg border bg-white px-3 py-2 no-underline hover:shadow-md', 'border-accent ring-2 ring-accent/40' => $state === 'open', 'border-slate-200' => $state !== 'open']) data-test="year-tile">
                    <b class="text-lg text-brand">{{ $y['year'] }}</b>
                    <span class="self-start rounded-full px-2 py-0.5 text-[11.5px] font-semibold {{ $pill[$state] }}">{{ $P['year_state'][$state] }}</span>
                </a>
            @endif
        </li>
    @endforeach
</ol>
