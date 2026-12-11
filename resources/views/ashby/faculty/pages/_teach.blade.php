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
@endphp
<section class="card" data-test="teach" x-data="{ len: '30' }">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="mb-1 text-xl font-bold">{{ $T['title'] }}: {{ $S['title'] }}</h2>
            <p class="soft mb-2 text-[13px]">{{ $T['lead'] }}</p>
        </div>
        <div class="flex flex-wrap gap-1" role="group" aria-label="{{ $T['title'] }}">
            @foreach ($T['lengths'] as $k => $label)
                <button type="button" class="btn min-h-8 px-2 py-1 text-xs" x-bind:class="len === '{{ $k }}' ? 'btn-main' : ''" x-on:click="len = '{{ $k }}'">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <p><b>{{ $T['parts']['goal'] }}:</b> {{ $S['goal'] }}</p>
    <p class="mb-1"><b>{{ $T['parts']['reading'] }}:</b></p>
    @if ($teach['readings'] !== [])
        @include('ashby.readings-list', ['items' => $teach['readings'], 'list' => 'teach'])
        <p class="text-[14px]"><b>{{ $T['parts']['summary'] }}:</b> {{ $S['summary'] }}</p>
    @endif
    @if ($teach['held_back'])
        <p class="soft text-[13px]">{{ $T['parts']['not_yet'] }}</p>
    @endif
    <p class="mb-1"><b>{{ $T['parts']['questions'] }}:</b></p>
    <ol class="list-decimal pl-6">
        @foreach ($S['questions'] as $i => $q)
            <li @if ($i > 0) x-show="len !== '15'" @endif>{{ $q }}</li>
        @endforeach
    </ol>
    <p x-show="len !== '15'"><b>{{ $T['parts']['pair'] }}:</b> {{ $S['pair'] }}</p>
    <p x-show="len === '45'"><b>{{ $T['parts']['team'] }}:</b> {{ $S['team'] }}</p>
    <p><b>{{ $T['parts']['look'] }}:</b> {{ $S['look'] }}</p>

    <h3 class="mt-3 mb-1 font-bold">{{ $T['parts']['figures'] }}</h3>
    @if ($FG['teams'] === [])
        <p class="soft">{{ $T['parts']['none'] }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="play-table" data-test="teach-figures">
                <thead><tr><th></th>@foreach ($teach['keys'] as $k)<th class="n">{{ $T['figures'][$k] }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($FG['teams'] as $row)
                        <tr><td>{{ $row['name'] }}</td>@foreach ($teach['keys'] as $k)<td class="n">{{ $fmt($k, $row['values'][$k]) }}</td>@endforeach</tr>
                    @endforeach
                    <tr><td><b>{{ $T['parts']['middle'] }}</b></td>@foreach ($teach['keys'] as $k)<td class="n"><b>{{ $fmt($k, $FG['middle'][$k]) }}</b></td>@endforeach</tr>
                    @if (array_filter($FG['reference']))
                        <tr class="soft"><td>{{ $T['parts']['reference'] }}</td>@foreach ($teach['keys'] as $k)<td class="n">{{ $FG['reference'][$k] === null ? '–' : strtr($T['parts']['range'], ['{low}' => $fmt($k, $FG['reference'][$k][0]), '{high}' => $fmt($k, $FG['reference'][$k][1])]) }}</td>@endforeach</tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif
    <p class="mt-2"><b>{{ $T['parts']['close'] }}:</b> {{ $S['close'] }}</p>
    <div class="flex flex-wrap items-center gap-2">
        <a class="btn" x-bind:href="'{{ $tpath }}?length=' + len" target="_blank">{{ $T['parts']['print'] }}</a>
        <a class="btn" x-bind:href="'{{ $tpath }}?figures=1&length=' + len" target="_blank">{{ $T['parts']['print_faculty'] }}</a>
        @if (count($teach['reached']) > 1)
            <span class="soft text-[13px]">{{ $T['pick'] }}:</span>
            @foreach ($teach['reached'] as $p)
                @foreach ($T['segments'] as $seg)
                    @if ($seg['point'] === $p && $p !== $teach['point'])
                        <a class="underline text-[13px]" href="?teach={{ $p }}">{{ $seg['title'] }}</a>
                    @endif
                @endforeach
            @endforeach
        @endif
    </div>
</section>
