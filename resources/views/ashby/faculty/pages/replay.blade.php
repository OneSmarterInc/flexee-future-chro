@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
        <h2 id="futures" class="mt-7 mb-2 scroll-mt-24 text-xl font-bold">{{ $F['replay']['title'] }}<x-tip k="replay_futures" /></h2>
        <p class="soft mb-2 text-[13px]">{{ $F['replay']['lead'] }}</p>
        @if ($replay)
            <div class="overflow-x-auto">
                <table class="play-table">
                    <thead><tr>@foreach ($F['replay']['columns'] as $i => $c)<th @class(['n' => $i > 0])>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($replay['teams'] as $r)
                            <tr>
                                <td>{{ $r['name'] }}</td>
                                @foreach ($futures as $f)
                                    <td @class(['n', 'font-bold' => $f === $section['future']])>{{ isset($r['futures'][$f]) ? number_format((float) $r['futures'][$f], 1) : '' }}</td>
                                @endforeach
                                <td class="n"><b>{{ number_format((float) $r['judgment'], 1) }}</b></td>
                                <td class="n">{{ number_format((float) $r['regret'], 1) }}</td>
                                <td class="n">{{ $r['forecast'] === null ? '—' : number_format((float) $r['forecast'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="soft mt-2 text-[13px]">{{ $F['replay']['reference'] }}:
                {{ collect($replay['reference'])->map(fn ($v, $k) => $F['reference_names'][$k].' '.number_format((float) $v, 1))->join(' · ') }}</p>
            <h2 id="decisions" class="mt-7 mb-2 scroll-mt-24 text-xl font-bold">{{ $words['replay']['decisions_title'] }}<x-tip k="replay_decisions" /></h2>
            <div data-test="replay-decisions">
                @foreach ($replay['teams'] as $r)
                    <details class="card mb-2">
                        <summary class="cursor-pointer font-bold">{{ $r['name'] }}</summary>
                        @foreach ($r['decisions'] as $y => $lines)
                            <p class="mt-2 mb-1 text-[13px] font-bold">{{ $y }}</p>
                            <ul class="list-disc pl-5 text-[14px]">
                                @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
                            </ul>
                        @endforeach
                    </details>
                @endforeach
            </div>
            @if ($assumptions)
                @php $A = $F['replay']['assumptions']; @endphp
                <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['title'] }}<x-tip k="replay_assumptions" /></h2>
                <p class="soft mb-2 text-[13px]">{{ $A['lead'] }}</p>
                <div class="overflow-x-auto" data-test="assumptions">
                    <table class="play-table">
                        <thead><tr>@foreach ($A['columns'] as $i => $c)<th @class(['n' => $i > 0])>{{ $c }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($assumptions['rows'] as $a)
                                <tr>
                                    <td>{{ ucfirst($a['unit']) }}<br><small class="soft">{{ $A['sources'][$a['source']] ?? $a['source'] }}</small></td>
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
            @endif
        @else
            <p class="soft">{{ $t($F['replay']['waiting'], ['year' => $lastYear]) }}</p>
        @endif

        <h2 id="debrief" class="mt-7 mb-2 scroll-mt-24 text-xl font-bold">{{ $F['ai']['debrief_title'] }}<x-tip k="replay_debrief" /></h2>
        @if ($ai['debrief']['text'])
            <p class="mb-2 whitespace-pre-line">{{ $ai['debrief']['text'] }}</p>
        @elseif ($ai['debrief']['note'])
            <p class="soft mb-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $ai['debrief']['note']]) }}</p>
        @endif
        @unless ($replay)
            <p class="soft mb-2 text-[13px]" data-test="debrief-wait">{{ $F['replay']['debrief_wait'] }}</p>
        @endunless
        @if ($replay && $ai['available'] && $aiOn('debrief'))
            <form method="POST" action="{{ $base }}/debrief" x-data="{ sending: false }" x-on:submit="sending = true">
                @csrf
                <span x-show="sending" x-cloak class="mr-2"><x-wait-dots /></span>
                <button class="btn">{{ $ai['debrief']['text'] ? $F['ai']['debrief_again'] : $F['ai']['debrief_button'] }}</button>
            </form>
        @endif
