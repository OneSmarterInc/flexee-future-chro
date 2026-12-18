{{-- RW-D57: Teach this now. The segment for where the class is, with the class's own figures from the engine's record. --}}
@php
    $T = $words['teaching'];
    $S = $teach['segment'];
    $FG = $teach['figures'];
    $fmt = function (string $k, ?float $v): string {
        if ($v === null) {
            return '–';
        }

        return match ($k) {
            'checking', 'intake' => round($v).'%',
            'profit' => ($v < 0 ? '−$' : '$').number_format(abs($v) / 1e6, 1).'M',
            'bench', 'judgment' => number_format($v, 2),
            'incidents' => number_format($v, 1),
            'opened' => $v >= 1 ? '✓' : '–',
            default => (string) round($v),
        };
    };
    $tpath = '/faculty/'.$section['id'].'/teach/'.$teach['point'];
    $ti = fn (string $d): string => '<span class="sec-icon size-8"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg></span>';
    $TI = [
        'goal' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM12 6a6 6 0 1 0 0 12 6 6 0 0 0 0-12zM12 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
        'reading' => 'M2 4h7a3 3 0 0 1 3 3v14a2 2 0 0 0-2-2H2zM22 4h-7a3 3 0 0 0-3 3v14a2 2 0 0 1 2-2h8z',
        'questions' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01',
        'pair' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
        'look' => 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
        'figures' => 'M3 3v18h18M7 16V10M12 16V6M17 16v-4',
        'close' => 'M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1zM4 22v-7',
    ];
@endphp
{{-- Screen clean-up, 16 Dec 2026: a header with the length and print buttons, then the plan in cards, two columns when
     there's room (the same partial fills half the page on Run the year, so the columns follow the box, not the screen). --}}
<section class="@container" data-test="teach" x-data="{ len: '30' }">
    <div class="card my-0">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-[1_1_18rem]">
                <p class="guide-label">{{ $T['title'] }}</p>
                <h2 class="text-xl font-bold" data-test="teach-title">{{ $S['title'] }}<x-tip k="teach_plan" /></h2>
                <p class="soft text-[13px]">{{ $T['lead'] }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="seg" role="group" aria-label="{{ $T['title'] }}">
                    @foreach ($T['lengths'] as $k => $label)
                        <button type="button" x-bind:class="len === '{{ $k }}' ? 'is-on' : ''" x-bind:aria-pressed="len === '{{ $k }}'" x-on:click="len = '{{ $k }}'">{{ $label }}</button>
                    @endforeach
                </div>
                <a class="btn min-h-8 px-2.5 py-1 text-[13px]" x-bind:href="'{{ $tpath }}?length=' + len" target="_blank">{{ $T['parts']['print'] }}</a>
                <a class="btn min-h-8 px-2.5 py-1 text-[13px]" x-bind:href="'{{ $tpath }}?figures=1&length=' + len" target="_blank">{{ $T['parts']['print_faculty'] }}</a>
            </div>
        </div>
        @if ($teach['next'])
            <p class="notice mt-3 mb-0" data-test="teach-next">{{ strtr($T['parts']['next'], ['{title}' => $teach['next']['title'], '{year}' => $teach['next']['year']]) }}</p>
        @endif
        <div class="teach-goal mt-3">
            {!! $ti($TI['goal']) !!}
            <div><h3 class="guide-head mb-0.5">{{ $T['parts']['goal'] }}</h3><p class="text-[15px] font-medium">{{ $S['goal'] }}</p></div>
        </div>
    </div>

    <div class="mt-4 grid items-start gap-4 @4xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="flex flex-col gap-4">
            <div class="card my-0">
                <div class="teach-head">{!! $ti($TI['reading']) !!}<h3>{{ $T['parts']['reading'] }}</h3></div>
                @if ($teach['readings'] !== [])
                    @include('ashby.readings-list', ['items' => $teach['readings'], 'list' => 'teach'])
                    <p class="sec-note mt-2 mb-0"><b>{{ $T['parts']['summary'] }}:</b> {{ $S['summary'] }}</p>
                @endif
                @if ($teach['held_back'])
                    <p class="soft text-[13px]">{{ $T['parts']['not_yet'] }}</p>
                @endif
            </div>
            <div class="card my-0">
                <div class="teach-head">{!! $ti($TI['questions']) !!}<h3>{{ $T['parts']['questions'] }}</h3></div>
                <ol class="guide-steps text-[14.5px]">
                    @foreach ($S['questions'] as $i => $q)
                        <li @if ($i > 0) x-show="len !== '15'" @endif>{{ $q }}</li>
                    @endforeach
                </ol>
            </div>
            {{-- Walk 11 Dec item 4: the exercise stands out in its own box. --}}
            <div class="teach-ex my-0" x-show="len !== '15'" data-test="teach-exercise">
                <h3>{{ $T['parts']['pair'] }}</h3>
                <p class="mb-0">{{ $S['pair'] }}</p>
            </div>
            <div class="teach-ex my-0" x-show="len === '45'">
                <h3>{{ $T['parts']['team'] }}</h3>
                <p class="mb-0">{{ $S['team'] }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            <div class="card my-0">
                <div class="teach-head">{!! $ti($TI['look']) !!}<h3>{{ $T['parts']['look'] }}</h3></div>
                <p class="mb-0">{{ $S['look'] }}</p>
            </div>
            <div class="card my-0">
                <div class="teach-head">{!! $ti($TI['figures']) !!}<h3>{{ $T['parts']['figures'] }}</h3></div>
                @if ($FG['teams'] === [])
                    <p class="soft">{{ $T['parts']['none'] }}</p>
                @else
                    <div class="overflow-x-auto rounded-lg border border-[#e3e7ea]">
                        <table class="play-table teach-figures my-0" data-test="teach-figures">
                            <thead><tr><th></th>@foreach ($teach['keys'] as $k)<th class="n">{{ $T['figures'][$k] }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($FG['teams'] as $row)
                                    <tr><td>{{ $row['name'] }}</td>@foreach ($teach['keys'] as $k)<td class="n">{{ $fmt($k, $row['values'][$k]) }}</td>@endforeach</tr>
                                @endforeach
                                <tr class="bg-[#f6fbf8]"><td><b>{{ $T['parts']['middle'] }}</b></td>@foreach ($teach['keys'] as $k)<td class="n"><b>{{ $fmt($k, $FG['middle'][$k]) }}</b></td>@endforeach</tr>
                                @if (array_filter($FG['reference']))
                                    <tr class="soft"><td>{{ $T['parts']['reference'] }}</td>@foreach ($teach['keys'] as $k)<td class="n">{{ $FG['reference'][$k] === null ? '–' : strtr($T['parts']['range'], ['{low}' => $fmt($k, $FG['reference'][$k][0]), '{high}' => $fmt($k, $FG['reference'][$k][1])]) }}</td>@endforeach</tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="card my-0 border-l-4 border-l-accent">
                <div class="teach-head">{!! $ti($TI['close']) !!}<h3>{{ $T['parts']['close'] }}</h3></div>
                <p class="mb-0 text-[15px] font-medium">{{ $S['close'] }}</p>
            </div>
            @if (count($teach['reached']) > 1)
                <div class="card my-0 text-[13px]">
                    <span class="soft">{{ $T['pick'] }}:</span>
                    @foreach ($teach['reached'] as $p)
                        @foreach ($T['segments'] as $seg)
                            @if ($seg['point'] === $p && $p !== $teach['point'])
                                <a class="ml-1 underline" href="?teach={{ $p }}">{{ $seg['title'] }}</a>
                            @endif
                        @endforeach
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
