@php
    $F = $words['faculty'];
    $RV = $F['replay']['view'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $icon = fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    $I = [
        'futures' => 'M3 3v18h18M7 16V10M12 16V6M17 16v-4',
        'decisions' => 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9',
        'numbers' => 'M4 21V14M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',
        'debrief' => 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z',
        'lock' => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4',
        'teams' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
        'best' => 'M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0zM17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3',
        'middle' => 'M3 12h18M12 3v18',
        'future' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM2 12h20',
    ];
    $rows = $replay ? collect($replay['teams']) : collect();
    $best = $rows->sortByDesc(fn ($r) => (float) $r['judgment'])->first();
    $middle = $rows->isEmpty() ? null : $rows->pluck('judgment')->map(fn ($v) => (float) $v)->median();
@endphp
    @if ($replay)
        {{-- The replay at a glance, then the table, the decisions, the numbers behind them and the debrief note. --}}
        <div class="mb-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-4" data-test="replay-summary">
            @foreach ([
                ['teams', $RV['teams'], (string) $rows->count()],
                ['best', $RV['best'], $best ? $best['name'].' · '.number_format((float) $best['judgment'], 1) : '—'],
                ['middle', $RV['middle'], $middle === null ? '—' : number_format((float) $middle, 1)],
                ['future', $RV['future'], $section['future'] ? $F['future']['names'][$section['future']] : '—'],
            ] as [$k, $label, $value])
                <div class="sum-tile hover:border-[#e3e7ea]">
                    <span class="sum-icon is-ok">{!! $icon($I[$k]) !!}</span>
                    <span class="min-w-0">
                        <span class="block text-[12px] font-semibold tracking-wide text-[#5b6770] uppercase">{{ $label }}</span>
                        <span class="block truncate text-[14px] font-semibold">{{ $value }}</span>
                    </span>
                </div>
            @endforeach
        </div>

        <section class="card sec my-0">
            <header class="sec-head">
                <span class="sec-icon">{!! $icon($I['futures']) !!}</span>
                <div class="min-w-0 flex-1"><h2 id="futures" class="scroll-mt-24 text-lg font-bold">{{ $F['replay']['title'] }}<x-tip k="replay_futures" /></h2></div>
            </header>
            <details class="sec-note">
                <summary class="cursor-pointer font-semibold text-brand">{{ $RV['how'] }}</summary>
                <p class="mt-1 mb-0">{{ $F['replay']['lead'] }}</p>
            </details>
            <div class="overflow-x-auto rounded-lg border border-[#e3e7ea]">
                <table class="play-table my-0">
                    <thead><tr>@foreach ($F['replay']['columns'] as $i => $c)<th @class(['n' => $i > 0])>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($replay['teams'] as $r)
                            <tr @class(['bg-[#f6fbf8]' => $best && $r['name'] === $best['name']])>
                                <td class="font-semibold">{{ $r['name'] }}</td>
                                @foreach ($futures as $f)
                                    <td @class(['n', 'font-bold text-brand' => $f === $section['future']])>{{ isset($r['futures'][$f]) ? number_format((float) $r['futures'][$f], 1) : '' }}</td>
                                @endforeach
                                <td class="n"><b>{{ number_format((float) $r['judgment'], 1) }}</b></td>
                                <td class="n">{{ number_format((float) $r['regret'], 1) }}</td>
                                <td class="n">{{ $r['forecast'] === null ? '—' : number_format((float) $r['forecast'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="soft mt-2 mb-0 text-[13px]">{{ $F['replay']['reference'] }}:
                {{ collect($replay['reference'])->map(fn ($v, $k) => $F['reference_names'][$k].' '.number_format((float) $v, 1))->join(' · ') }}</p>
        </section>

        <section class="card sec mt-4">
            <header class="sec-head">
                <span class="sec-icon">{!! $icon($I['decisions']) !!}</span>
                <div class="min-w-0 flex-1">
                    <h2 id="decisions" class="scroll-mt-24 text-lg font-bold">{{ $words['replay']['decisions_title'] }}<x-tip k="replay_decisions" /></h2>
                    <p class="soft text-[13px]">{{ $RV['decisions_lead'] }}</p>
                </div>
            </header>
            <div class="grid items-start gap-3 lg:grid-cols-2" data-test="replay-decisions">
                @foreach ($replay['teams'] as $r)
                    <details class="read-group">
                        <summary class="read-group-head">
                            <span class="font-bold">{{ $r['name'] }}</span>
                            <span class="pill">{{ number_format((float) $r['judgment'], 1) }}</span>
                        </summary>
                        <div class="px-3 py-2">
                            @foreach ($r['decisions'] as $y => $lines)
                                <p class="mt-2 mb-1 text-[13px] font-bold text-brand">{{ $y }}</p>
                                <ul class="guide-list text-[13.5px]">
                                    @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
                                </ul>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </div>
        </section>

        @if ($assumptions)
            @php $A = $F['replay']['assumptions']; @endphp
            {{-- Long, and for the debrief rather than before it, so it opens on request. --}}
            <details class="card sec mt-4 [&[open]_.show-numbers]:hidden">
                <summary class="sec-head mb-0 cursor-pointer list-none border-b-0 pb-0">
                    <span class="sec-icon">{!! $icon($I['numbers']) !!}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold">{{ $A['title'] }}<x-tip k="replay_assumptions" /></h2>
                        <p class="soft text-[13px]">{{ $A['lead'] }}</p>
                    </div>
                    <span class="btn show-numbers min-h-8 px-2.5 py-1 text-[13px]">{{ $RV['numbers_show'] }}</span>
                </summary>
                <div class="mt-3 overflow-x-auto rounded-lg border border-[#e3e7ea]" data-test="assumptions">
                    <table class="play-table my-0">
                        <thead><tr>@foreach ($A['columns'] as $i => $c)<th @class(['n' => $i > 0])>{{ $c }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($assumptions['rows'] as $a)
                                <tr>
                                    <td class="min-w-[18rem]">{{ ucfirst($a['unit']) }}<br><small class="soft">{{ $A['sources'][$a['source']] ?? $a['source'] }}</small></td>
                                    <td class="n">{{ rtrim(rtrim(number_format((float) $a['value'], 4, '.', ','), '0'), '.') }}</td>
                                    <td class="n">{{ number_format((float) $a['builder_low'], 1) }}</td>
                                    <td class="n">{{ number_format((float) $a['builder_high'], 1) }}</td>
                                    <td class="n">{{ $F['reference_names'][$a['best_low']] }}</td>
                                    <td class="n">{{ $F['reference_names'][$a['best_high']] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    @else
        {{-- Before the replay: say when it opens and what will be here. --}}
        <section class="card sec my-0">
            <header class="sec-head">
                <span class="sec-icon bg-[#fdf3e1] text-[#b7791f]">{!! $icon($I['lock']) !!}</span>
                <div class="min-w-0 flex-1">
                    <h2 id="futures" class="scroll-mt-24 text-lg font-bold">{{ $RV['waiting_title'] }}<x-tip k="replay_futures" /></h2>
                    <p class="text-[14px]">{{ $t($F['replay']['waiting'], ['year' => $lastYear]) }}</p>
                </div>
            </header>
            <h3 class="guide-head">{{ $RV['coming'] }}</h3>
            <ol class="guide-steps text-[14px]">
                @foreach ($RV['coming_list'] as $line)<li>{{ $line }}</li>@endforeach
            </ol>
            <details class="sec-note mt-3 mb-0">
                <summary class="cursor-pointer font-semibold text-brand">{{ $RV['how'] }}</summary>
                <p class="mt-1 mb-0">{{ $F['replay']['lead'] }}</p>
            </details>
        </section>
    @endif

    <section class="card sec mt-4">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($I['debrief']) !!}</span>
            <div class="min-w-0 flex-1"><h2 id="debrief" class="scroll-mt-24 text-lg font-bold">{{ $F['ai']['debrief_title'] }}<x-tip k="replay_debrief" /></h2></div>
        </header>
        @if ($ai['debrief']['text'])
            <div class="sec-band mb-3 text-[14.5px] whitespace-pre-line">{{ $ai['debrief']['text'] }}</div>
        @elseif ($ai['debrief']['note'])
            <p class="soft mb-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $ai['debrief']['note']]) }}</p>
        @endif
        @unless ($replay)
            <p class="soft mb-0 text-[13px]" data-test="debrief-wait">{{ $F['replay']['debrief_wait'] }}</p>
        @endunless
        @if ($replay && ! $ai['debrief']['text'] && ! ($ai['available'] && $aiOn('debrief')))
            <p class="soft mb-0 text-[13px]">{{ $ai['available'] ? $RV['debrief_off'] : $RV['debrief_server_off'] }}</p>
        @endif
        @if ($replay && $ai['available'] && $aiOn('debrief'))
            <form method="POST" action="{{ $base }}/debrief" x-data="{ sending: false }" x-on:submit="sending = true">
                @csrf
                <span x-show="sending" x-cloak class="mr-2"><x-wait-dots /></span>
                <button @class(['btn', 'btn-main' => ! $ai['debrief']['text']])>{{ $ai['debrief']['text'] ? $F['ai']['debrief_again'] : $F['ai']['debrief_button'] }}</button>
            </form>
        @endif
    </section>
