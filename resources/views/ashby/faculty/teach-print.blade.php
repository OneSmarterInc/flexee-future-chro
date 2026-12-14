{{-- RW-D57: one segment as a page to print. The handout has no figures; the instructor's copy adds them. --}}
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
    $questions = $length === '15' ? array_slice($S['questions'], 0, 1) : $S['questions'];
@endphp
<x-site :title="$S['title']" :sub="$section['name']" narrow plain>
    <div class="play" data-test="teach-print">
        <h1>{{ $S['title'] }}</h1>
        <p class="soft">{{ $T['lengths'][$length] }}</p>
        @if ($teach['readings'] !== [])
            <h2>{{ $T['parts']['reading'] }}</h2>
            @include('ashby.readings-list', ['items' => $teach['readings'], 'list' => 'print'])
        @endif
        <h2>{{ $T['parts']['questions'] }}</h2>
        <ol class="list-decimal pl-6">@foreach ($questions as $q)<li>{{ $q }}</li>@endforeach</ol>
        @if ($length !== '15')
            <div class="teach-ex"><h3>{{ $T['parts']['pair'] }}</h3><p class="mb-0">{{ $S['pair'] }}</p></div>
        @endif
        @if ($length === '45')
            <div class="teach-ex"><h3>{{ $T['parts']['team'] }}</h3><p class="mb-0">{{ $S['team'] }}</p></div>
        @endif
        @if ($withFigures)
            <h2>{{ $T['parts']['goal'] }}</h2>
            <p>{{ $S['goal'] }}</p>
            <p><b>{{ $T['parts']['summary'] }}:</b> {{ $S['summary'] }}</p>
            <p><b>{{ $T['parts']['look'] }}:</b> {{ $S['look'] }}</p>
            <h2>{{ $T['parts']['figures'] }}</h2>
            <table class="play-table teach-figures" data-test="teach-print-figures">
                <thead><tr><th></th>@foreach ($teach['keys'] as $k)<th class="n">{{ $T['figures'][$k] }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($FG['teams'] as $row)
                        <tr><td>{{ $row['name'] }}</td>@foreach ($teach['keys'] as $k)<td class="n">{{ $fmt($k, $row['values'][$k]) }}</td>@endforeach</tr>
                    @endforeach
                    <tr><td><b>{{ $T['parts']['middle'] }}</b></td>@foreach ($teach['keys'] as $k)<td class="n"><b>{{ $fmt($k, $FG['middle'][$k]) }}</b></td>@endforeach</tr>
                </tbody>
            </table>
            <p><b>{{ $T['parts']['close'] }}:</b> {{ $S['close'] }}</p>
        @endif
        <p class="print:hidden"><a class="btn" href="/faculty/{{ $section['id'] }}">{{ $T['parts']['back'] }}</a></p>
    </div>
</x-site>
