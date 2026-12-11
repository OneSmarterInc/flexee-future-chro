@php
    $C = $words['common'];
    $W = $words['replay'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $money = fn (float $m): string => ($m < 0 ? '−$' : '$').number_format(abs($m), 1).'M';
    $bars = collect($replay['reference'])->put('you', $replay['judgment'])->sortDesc();
    $E = $W['ending'];
    $F = $E['firm'];
    $lightClass = ['green' => 'text-[#2f7d32]', 'amber' => 'text-[#a86400]', 'red' => 'text-[#c62828]'];
    $firm = [
        $t($ending['flawed'] > 0 && $ending['found'] * 2 < $ending['flawed'] ? $F['found_few'] : $F['found'], ['found' => $ending['found'], 'flawed' => $ending['flawed']]),
        $ending['experienced'] >= 300 ? $t($F['middle_held'], ['end' => $ending['experienced'], 'last' => $ending['last']]) : $t($F['middle_fell'], ['end' => $ending['experienced'], 'strain' => $ending['strain']]),
        $t($F['pipeline'], ['bench' => $ending['bench']]),
        $t($F['trust'], ['trust' => $ending['trust']]).' '.$F[$ending['trust_kind']],
        $ending['ruth'] !== null ? $F['ruth'][$ending['ruth']] : null,
        $t($F['judgment'], ['judgment' => $ending['judgment'], 'position' => $F['positions'][$ending['position']]]),
    ];
    $copyText = collect($paragraphs)->map(fn ($p, $y) => $y.': '.($p ?? ''))->join("\n\n");
@endphp
<x-site :title="$W['title']" :sub="$C['company'].' · '.$team['name']">
    <div class="play">
        <h1>{{ $W['title'] }}</h1>
        <p>{{ $t($W['happened'], ['future' => $W['futures'][$future]]) }}</p>
        <h2>{{ $E['view_title'] }}</h2>
        <p>{{ $E['view_lead'] }}</p>
        <div class="overflow-x-auto" data-test="ending-view">
            <table class="play-table">
                <thead><tr>@foreach ($E['view_columns'] as $i => $c)<th @class(['n' => $i > 0])>{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($ending['years'] as $r)
                        <tr>
                            <td>{{ $r['year'] }}</td>
                            <td class="n {{ $lightClass[\App\Ashby\Game\Ending::light('profit', $r['profit'])] }}">{{ $money($r['profit'] / 1e6) }}</td>
                            <td class="n {{ $lightClass[\App\Ashby\Game\Ending::light('trust', $r['trust'])] }}">{{ round($r['trust']) }}</td>
                            <td class="n {{ $lightClass[\App\Ashby\Game\Ending::light('strain', $r['strain'])] }}">{{ round($r['strain']) }}</td>
                            <td class="n {{ $lightClass[\App\Ashby\Game\Ending::light('bench', $r['bench'])] }}">{{ number_format($r['bench'], 2) }}</td>
                            <td class="n {{ $lightClass[\App\Ashby\Game\Ending::light('incidents', $r['incidents'])] }}">{{ $r['incidents'] < 0.05 ? $words['results']['incidents_none'] : ($r['incidents'] < 1 ? $words['results']['incidents_under'] : round($r['incidents'])) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="soft text-[13px]">{{ $E['view_note'] }}</p>
        <div class="overflow-x-auto">
            <table class="play-table">
                <thead><tr>@foreach ($W['columns'] as $i => $c)<th @class(['n' => $i > 0])>{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($replay['futures'] as $f => $x)
                        <tr>
                            <td>{{ $W['futures'][$f] }} @if ($f === $future)<small class="soft">{{ $W['happened_tag'] }}</small>@endif</td>
                            <td class="n">{{ $money((float) $x['cum_profit_m']) }}</td>
                            <td class="n">{{ number_format((float) $x['end_bench'], 2) }}</td>
                            <td class="n">{{ round((float) $x['end_trust']) }}</td>
                            <td class="n"><b>{{ number_format((float) $x['overall'], 1) }}</b></td>
                            <td class="n">{{ number_format((float) $replay['shortfall'][$f], 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="soft mt-2">{{ $W['overall_note'] }}</p>
        <h2>{{ $t($W['judgment_title'], ['value' => number_format((float) $replay['judgment'], 1)]) }}</h2>
        <p>{{ $W['judgment_body'] }}</p>
        <h2 data-test="replay-regret">{{ $t($W['regret_title'], ['value' => number_format((float) $replay['regret'], 1)]) }}</h2>
        <p>{{ $W['regret_body'] }}</p>
        <p class="soft text-[13px]">{{ $t($W['regret_note'], ['list' => collect($replay['reference_regret'])->map(fn ($v, $k) => $W['teams'][$k].' '.number_format((float) $v, 1))->join(', ')]) }}</p>
        <div class="card">
            @foreach ($bars as $k => $v)
                <div class="my-1.5 flex items-center gap-2.5">
                    <span @class(['flex-[0_0_120px]', 'font-extrabold' => $k === 'you'])>{{ $W['teams'][$k] }}</span>
                    <span class="relative h-[22px] flex-1 rounded bg-[#f6f7f8]">
                        <span @class(['absolute inset-y-0 left-0 rounded', 'bg-[#ffd84a]' => $k === 'you', 'bg-[#e3e6ea]' => $k !== 'you'])
                            style="width: {{ max(2, ((float) $v / 80) * 100) }}%"></span>
                    </span>
                    <b class="flex-[0_0_48px] text-right">{{ number_format((float) $v, 1) }}</b>
                </div>
            @endforeach
            <p class="soft text-[13px]">{{ $W['teams_note'] }}</p>
        </div>
        <h2>{{ $W['forecast_title'] }}</h2>
        <div data-test="replay-forecast">
            <p>{{ $t($W['forecast_lead'], ['future' => $W['futures'][$future]]) }}</p>
            <p>{{ collect($forecast['years'])->map(fn ($y, $yr) => $y['left'] ? $t($W['forecast_left'], ['year' => $yr]) : $t($W['forecast_year'], ['year' => $yr, 'pct' => $y['on_happened']]))->join(' · ') }}</p>
            @if ($forecast['score'] !== null)
                <p><b>{{ $t($W['forecast_score'], ['score' => number_format((float) $forecast['score'], 2)]) }}</b></p>
            @endif
        </div>
        <h2>{{ $W['checking_title'] }}</h2>
        <p data-test="replay-checking">{{ $t($W['checking_line'], ['checked' => $checking['checked'], 'years' => $checking['years']]) }}
            @if ($checking['flawed_years'] > 0)
                {{ $t($W['checking_found'], ['found' => $checking['found'], 'flawed' => $checking['flawed_years']]) }}
            @endif
            @if ($checking['sound_years'] > 0)
                {{ $t($W['checking_sound'], ['minutes' => $checking['sound_minutes']]) }}
            @endif
        </p>
        <h2>{{ $W['decisions_title'] }}</h2>
        <div data-test="replay-decisions">
            @foreach ($decisions as $y => $lines)
                <details class="card mb-2" @if ($loop->first) open @endif>
                    <summary class="cursor-pointer font-bold">{{ $y }}</summary>
                    <ul class="mt-2 list-disc pl-5 text-[14px]">
                        @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
                    </ul>
                </details>
            @endforeach
        </div>
        <h2>{{ $E['futures_title'] }}</h2>
        <div data-test="ending-futures">
            @foreach ($ending['standing'] as $f => $kind)
                <p>{{ $E['futures'][$f][$kind] }}</p>
            @endforeach
            <p><b>{{ $ending['weakest_happened'] ? $E['weakest_happened'] : $E['weakest_other'] }}</b></p>
        </div>
        <h2>{{ $E['lessons_title'] }}</h2>
        <div data-test="ending-lessons">
            @foreach ($E['lessons'] as $i => $lesson)
                <div class="card mb-2">
                    <p class="font-bold">{{ $i + 1 }}. {{ $lesson['title'] }}</p>
                    <p>{{ $lesson['body'] }}</p>
                    @if ($firm[$i] !== null)
                        <p class="soft"><b>{{ $E['firm_label'] }}</b> {{ $firm[$i] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
        @if ($ending['board'] !== null)
            <h2>{{ $words['results']['board_title'] }}</h2>
            <p data-test="ending-board">{{ $words['results']['board'][$ending['board']] }}</p>
        @endif
        @if ($ending['full'])
            <h2>{{ $E['vision_title'] }}</h2>
            <div data-test="ending-vision">
                @foreach ($E['vision'] as $para)
                    <p>{{ $para }}</p>
                @endforeach
            </div>
        @endif
        <h2>{{ $E['questions_title'] }}</h2>
        <ol class="list-decimal pl-6" data-test="ending-questions">
            @foreach ($E['questions'] as $q)
                <li>{{ $q }}</li>
            @endforeach
        </ol>
        @if ($readings !== [])
            <h2>{{ $words['readings']['lists']['debrief']['title'] }}</h2>
            <p>{{ $words['readings']['lists']['debrief']['lead'] }}</p>
            @include('ashby.readings-list', ['items' => $readings, 'list' => 'debrief'])
        @endif
        <h2>{{ $W['paragraphs_title'] }}</h2>
        @foreach ($paragraphs as $y => $p)
            <p><b>{{ $y }}:</b> {{ $p ?: $W['none_written'] }}</p>
        @endforeach
        <div x-data="{ said: '' }" class="flex items-center gap-2.5">
            <button type="button" class="btn btn-main"
                x-on:click="navigator.clipboard.writeText(@js($copyText)).then(() => said = @js($W['copied']), () => said = @js($W['copy_failed']))">{{ $W['copy'] }}</button>
            <span class="soft text-[13px]" x-text="said"></span>
        </div>
    </div>
</x-site>
