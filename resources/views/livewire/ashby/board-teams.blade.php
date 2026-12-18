@php
    $F = $words['faculty'];
    $year = $this->year;
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $money = fn (float $x): string => ($x < 0 ? '−$' : '$').number_format(abs($x) / 1e6, 1).'M';
    $threadName = fn (string $id): array => collect($F['threads']['list'])->firstWhere('id', $id) ?? [];
@endphp
<div wire:poll.15s>
    @if ($show === 'teams')
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($F['teams']['title'], ['year' => $year]) }}<x-tip k="run_teams" /></h2>
    <div class="overflow-x-auto">
        <table class="play-table">
            <thead><tr>@foreach ($F['teams']['columns'] as $i => $c)<th @class(['n' => $i > 1])>{{ $c }}</th>@endforeach</tr></thead>
            @foreach ($teams as $row)
                @php
                    $status = $row['status'] === 'confirmed'
                        ? ($row['closed_by_staff'] ? $F['teams']['closed_by_you'] : $t($F['teams']['confirmed'], ['seat' => $row['confirmed_by'] ?? '']))
                        : $F['teams'][$row['status']];
                @endphp
                <tbody x-data="{ open: false }" wire:key="team-{{ $row['id'] }}">
                    <tr>
                        <td><button type="button" class="btn" x-on:click="open = ! open" x-bind:aria-expanded="open">{{ $row['name'] }}</button></td>
                        <td>{{ $status }}@php($droppedCount = count($row['ai_notes']) + ($row['feedback_note'] && ! $row['feedback'] ? 1 : 0))@if ($droppedCount > 0)<br><span class="error text-[12px]" data-test="ai-dropped" title="{{ collect($row['ai_notes'])->pluck('note')->push($row['feedback'] ? null : $row['feedback_note'])->filter()->join(' · ') }}">{{ $t($droppedCount === 1 ? $F['ai']['dropped_one'] : $F['ai']['dropped_many'], ['n' => $droppedCount]) }}</span>@endif</td>
                        <td class="n">{{ $row['minutes'] }}</td>
                        <td class="n">{{ $row['checks'] }}</td>
                        <td class="n">{{ $row['figures'] ? $money((float) $row['figures']['profit']) : '—' }}</td>
                        <td class="n">{{ $row['figures'] ? \App\Ashby\Ai\Writer::dial('trust', (float) $row['figures']['trust']) : '—' }}</td>
                        <td class="n">{{ $row['figures'] ? \App\Ashby\Ai\Writer::dial('strain', (float) $row['figures']['strain']) : '—' }}</td>
                    </tr>
                    <tr x-show="open" x-cloak>
                        <td colspan="7" class="text-[13px]">
                            <p class="mb-1"><b>{{ $F['teams']['members'] }}:</b> {{ collect($row['members'])->map(fn ($m) => $m['name'].' ('.$m['seat'].')')->join(', ') ?: $F['teams']['members_none'] }}</p>
                            <p class="mb-1"><b>{{ $F['teams']['moment'] }}:</b> {{ $row['moment'] ?: $F['teams']['none'] }}</p>
                            <p class="mb-1"><b>{{ $F['teams']['paragraph'] }}:</b> {{ $row['paragraph'] ?: $F['teams']['none'] }}</p>
                            @if ($row['feedback'])
                                <p class="mb-1"><b>{{ $F['ai']['feedback'] }}:</b> {{ $row['feedback'] }}</p>
                            @elseif ($row['feedback_note'])
                                <p class="soft mb-1">{{ $F['ai']['feedback'] }}: {{ $t($F['ai']['dropped'], ['note' => $row['feedback_note']]) }}</p>
                            @endif
                            @if (count($row['ai_notes']))
                                <p class="mb-1"><b>{{ $F['ai']['table_notes'] }}:</b></p>
                                <ul class="mb-2 list-disc pl-5">
                                    @foreach ($row['ai_notes'] as $n)
                                        <li>{{ $n['person'] }}: "{{ $n['question'] }}" · {{ $n['note'] }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <div class="my-2 flex flex-wrap gap-2">
                                @if ($row['status'] !== 'not_started')
                                    <a href="{{ $base }}/teams/{{ $row['id'] }}/years/{{ $year }}" class="btn">{{ $F['teams']['details'] }}</a>
                                @endif
                                @if ($row['can_reopen'])
                                    <form method="POST" action="{{ $base }}/teams/{{ $row['id'] }}/years/{{ $year }}/reopen">
                                        @csrf
                                        <button class="btn" title="{{ $t($F['teams']['reopen_note'], ['year' => $year]) }}">{{ $t($F['teams']['reopen'], ['year' => $year]) }}</button>
                                    </form>
                                @endif
                            </div>
                            @if (count($row['threads']))
                                <h3 class="mt-3 mb-1 font-bold">{{ $F['threads']['title'] }}</h3>
                                <table class="play-table">
                                    <thead><tr>@foreach ($F['threads']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                                    <tbody>
                                        @foreach ($row['threads'] as $th)
                                            <tr>
                                                <td>{{ $threadName($th['id'])['choice'] ?? '' }} ({{ $th['from'] }})</td>
                                                <td>{{ $th['value'] }}</td>
                                                <td>{{ $threadName($th['id'])['comes_back'] ?? '' }}</td>
                                                <td>{{ $th['returns'] }}</td>
                                                <td>{{ $th['seen'] ?? $F['threads']['not_yet'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </td>
                    </tr>
                </tbody>
            @endforeach
        </table>
    @php($through = collect($teams)->pluck('figures.year')->filter()->first())
    @if ($through)
        <p class="soft mt-1 text-[13px]" data-test="results-note">{{ $t($F['teams']['results_note'], ['through' => $through]) }}</p>
    @endif
    </div>

    @php($FD = $F['found'])
    @php($foundRows = collect($teams)->filter(fn ($r) => $r['found'] !== null)->sortBy(fn ($r) => count($r['found']['facts']) + count($r['found']['checks']))->values())
    <h2 class="mt-7 mb-1 text-xl font-bold">{{ $t($FD['title'], ['year' => $year]) }}<x-tip k="run_found" /></h2>
    <p class="soft mb-2 text-[13px]">{{ $FD['lead'] }}</p>
    <div class="overflow-x-auto" data-test="found">
        <table class="play-table">
            <thead><tr>@foreach ($FD['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            @forelse ($foundRows as $row)
                @php($fd = $row['found'])
                <tbody x-data="{ open: false }" wire:key="found-{{ $row['id'] }}">
                    <tr>
                        <td><button type="button" class="btn" x-on:click="open = ! open" x-bind:aria-expanded="open">{{ $row['name'] }}</button></td>
                        <td>{{ $t($FD['of'], ['n' => count($fd['facts']), 'total' => $fd['facts_total']]) }}</td>
                        <td>{{ $t($FD['of'], ['n' => count($fd['checks']), 'total' => $fd['checks_total']]) }}</td>
                        <td>{{ $FD['flaw'][$fd['flaw']] }}</td>
                        <td>@if ($fd['answered'] && $fd['choice'] !== null){{ $t($FD['answered_choice'], ['choice' => is_numeric($fd['choice']) ? $t($FD['offers'], ['n' => $fd['choice']]) : $fd['choice']]) }}@elseif ($fd['answered']){{ $t($FD['answered'], ['who' => $fd['who']]) }}@elseif ($fd['choice'] !== null){{ $t($FD['no_message'], ['choice' => is_numeric($fd['choice']) ? $t($FD['offers'], ['n' => $fd['choice']]) : $fd['choice']]) }}@else{{ $t($FD['not_answered'], ['who' => $fd['who']]) }}@endif</td>
                    </tr>
                    <tr x-show="open" x-cloak>
                        <td colspan="5" class="text-[13px]">
                            <p class="mb-1"><b>{{ $FD['facts_title'] }}:</b> {{ count($fd['facts']) ? '' : $FD['none'] }}</p>
                            @if (count($fd['facts']))
                                <ul class="mb-2 list-disc pl-5">@foreach ($fd['facts'] as $f)<li>{{ $f['person'] }}: "{{ $f['says'] }}"</li>@endforeach</ul>
                            @endif
                            <p class="mb-1"><b>{{ $FD['checks_title'] }}:</b> {{ count($fd['checks']) ? implode(' · ', $fd['checks']) : $FD['none'] }}</p>
                        </td>
                    </tr>
                </tbody>
            @empty
                <tbody><tr><td colspan="5" class="soft">{{ $FD['not_started'] }}</td></tr></tbody>
            @endforelse
        </table>
    </div>

    @else
    <h2 class="mt-2 mb-2 text-xl font-bold">{{ $t($F['panel']['title'], ['year' => $year]) }}<x-tip k="after_class" /></h2>
    <p class="soft mb-2 text-[13px]">{{ $F['panel']['lead'] }}</p>
    <div class="card">
        @if (! $panel['confirmed'])
            <p class="soft" data-test="panel-none">{{ $t($F['panel']['none'], ['year' => $year]) }}</p>
        @else
        <p class="mb-1"><b>{{ $F['panel']['intake'] }}:</b> {{ collect($panel['intake'])->map(fn ($x) => $x['name'].' '.$x['value'].'%')->join(' · ') ?: '—' }}</p>
        <p class="mb-1"><b>{{ $F['panel']['modes'] }}:</b> {{ collect($panel['modes'])->map(fn ($n, $m) => $F['panel']['mode_names'][$m].' '.$n)->join(' · ') }}</p>
        <p class="mb-1"><b>{{ $F['panel']['alone'] }}:</b> {{ $panel['alone'] }} / {{ $panel['confirmed'] }}</p>
        @if ($year === 2032)
            <p class="mb-1"><b>{{ $F['panel']['ruth'] }}:</b> {{ collect($panel['ruth'])->map(fn ($n, $k) => $F['panel']['ruth_names'][$k].' '.$n)->join(' · ') }}</p>
        @endif
        @if ($panel['odds'])
            <p class="mb-1" data-test="panel-odds"><b>{{ $F['panel']['odds'] }}:</b> {{ collect($panel['odds'])->map(fn ($v, $f) => $F['future']['names'][$f].' '.$v.'%')->join(' · ') }}</p>
        @endif
        @if ($year === 2027)
            <p class="mb-1"><b>{{ $F['panel']['checked'] }}:</b> {{ $panel['checked'] }} / {{ $panel['confirmed'] }}</p>
        @endif
        @endif
    </div>
    @endif
</div>
