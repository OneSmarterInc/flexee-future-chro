@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
    @include('ashby.faculty.pages._strip', ['to' => '/after'])

    <div x-data="{ tab: '{{ in_array((string) session('tab', request('tab')), ['class', 'reading', 'marks', 'threads'], true) ? session('tab', request('tab')) : 'class' }}' }">
        <div class="mb-3 flex flex-wrap gap-2" role="tablist">
            @foreach ($F['pages']['after']['tabs'] as $key => $label)
                <button type="button" role="tab" class="btn" x-bind:class="tab === '{{ $key }}' ? 'btn-main' : ''" x-bind:aria-selected="tab === '{{ $key }}'" x-on:click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div x-show="tab === 'class'" role="tabpanel">
            <livewire:ashby.board-teams :section-id="$section['id']" :year="$year" show="panel" />
        </div>
        <div x-show="tab === 'reading'" x-cloak role="tabpanel">
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($F['ai']['reading_title'], ['year' => $year]) }}<x-tip k="after_reading" /></h2>
    @if ($ai['reading']['reading'] ?? null)
        <p class="mb-2">{{ $ai['reading']['reading'] }}</p>
    @elseif ($ai['reading']['reading_note'] ?? null)
        <p class="soft mb-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $ai['reading']['reading_note']]) }}</p>
    @endif
    @if ($ai['available'] && $aiOn('reading'))
        <form method="POST" action="{{ $base }}/years/{{ $year }}/reading" x-data="{ sending: false }" x-on:submit="sending = true">
            @csrf
            <span x-show="sending" x-cloak class="mr-2"><x-wait-dots /></span>
            <button class="btn" title="{{ $t($F['ai']['reading_wait'], ['year' => $year]) }}" @disabled(collect($teams)->contains(fn ($r) => $r['status'] !== 'confirmed'))>
                {{ ($ai['reading']['reading'] ?? null) ? $F['ai']['reading_again'] : $F['ai']['reading_button'] }}</button>
        </form>
    @endif

        </div>
        <div x-show="tab === 'marks'" x-cloak role="tabpanel">
            {{-- RW-D69: grading as in DigitalCo. A queue of Waiting and Graded; Grade opens the full page. --}}
            @php
                $G = $F['grades'];
                $withParagraph = array_values(array_filter($teams, fn ($r) => trim((string) $r['paragraph']) !== ''));
                $gWaiting = array_values(array_filter($withParagraph, fn ($r) => $r['writing']['mark'] === null));
                $gGraded = array_values(array_filter($withParagraph, fn ($r) => $r['writing']['mark'] !== null));
                $yearClosed = (collect($years)->firstWhere('year', $year)['state'] ?? '') === 'closed';
                $drafts = $ai['available'] && $aiOn('marking');
                // G1: drafts start once the year is closed and the paragraphs are final.
                $toDraft = $drafts && $yearClosed ? array_values(array_map(fn ($r) => $r['id'], array_filter($gWaiting, fn ($r) => $r['writing']['draft'] === null && $r['writing']['draft_note'] === null))) : [];
                $fmt = fn (float $n): string => rtrim(rtrim(number_format($n, 1), '0'), '.');
            @endphp
            <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($G['title'], ['year' => $year]) }}<x-tip k="after_grades" /></h2>
            <p class="soft mb-3 text-[13px]">{{ $G['lead'] }}</p>
            <p class="mb-3 text-[13px]" data-test="rubric"><b>{{ $G['parts_title'] }}:</b> {{ implode(' · ', array_map(fn ($p) => $p[0], $G['parts'])) }}</p>
            <div x-data="{ sub: 'waiting', drafting: @js($toDraft), started: false,
                    async run() {
                        if (this.started || this.drafting.length === 0) return;
                        this.started = true;
                        // One pass a visit: if a draft couldn't be written, the row says why rather than trying again and again.
                        const key = 'graded-{{ $section['id'] }}-{{ $year }}-' + this.drafting.join('-');
                        try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (e) {}
                        const token = document.querySelector('meta[name=csrf-token]')?.content ?? '';
                        for (const id of [...this.drafting]) {
                            try { await fetch('{{ $base }}/teams/' + id + '/years/{{ $year }}/mark/draft', { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }); } catch (e) {}
                        }
                        window.location.href = '{{ $base }}/after/{{ $year }}?tab=marks';
                    } }"
                x-effect="if (tab === 'marks') run()" data-test="grades">
                <div class="mb-3 flex flex-wrap gap-2" role="tablist">
                    <button type="button" class="btn" x-bind:class="sub === 'waiting' ? 'btn-main' : ''" x-on:click="sub = 'waiting'" data-test="grades-waiting">{{ $t($G['waiting'], ['n' => count($gWaiting)]) }}</button>
                    <button type="button" class="btn" x-bind:class="sub === 'graded' ? 'btn-main' : ''" x-on:click="sub = 'graded'" data-test="grades-graded">{{ $t($G['graded'], ['n' => count($gGraded)]) }}</button>
                </div>
                @if ($withParagraph === [])
                    <p class="soft">{{ $t($G['empty'], ['year' => $year]) }}</p>
                @endif
                <div x-show="sub === 'waiting'">
                    @if ($withParagraph !== [] && $gWaiting === [])<p class="soft">{{ $t($G['all_graded'], ['year' => $year]) }}</p>@endif
                    @if ($gWaiting !== [] && $drafts && ! $yearClosed)<p class="soft mb-2 text-[13px]">{{ $t($G['not_yet'], ['year' => $year]) }}</p>@endif
                    @foreach ($gWaiting as $r)
                        @php $w = $r['writing']; @endphp
                        <div class="card mb-2 flex flex-wrap items-center gap-3" data-test="grade-row-{{ $r['id'] }}">
                            <b class="min-w-[8ch]">{{ $r['name'] }}</b>
                            <span class="min-w-0 flex-1 text-[14px]">
                                @if (! empty($w['draft']['parts']))
                                    <b>{{ $t($G['drafted'], ['total' => $fmt((float) $w['draft']['total'])]) }}</b>
                                    <span class="soft"> · @foreach ($w['draft']['parts'] as $k => $part){{ $G['parts'][$k][0] }} {{ $fmt((float) $part['score']) }}@if (! $loop->last) · @endif @endforeach</span>
                                @elseif ($w['draft_note'])
                                    <span class="soft">{{ $t($G['no_draft'], ['reason' => rtrim((string) $w['draft_note'], '.')]) }}</span>
                                @elseif (in_array($r['id'], $toDraft, true))
                                    <span class="soft">{{ $G['drafting'] }}</span> <x-wait-dots />
                                @endif
                            </span>
                            <a class="btn btn-main" href="{{ $base }}/grade/{{ $r['id'] }}/{{ $year }}" data-test="grade-{{ $r['id'] }}">{{ $G['grade'] }}</a>
                        </div>
                    @endforeach
                </div>
                <div x-show="sub === 'graded'" x-cloak>
                    @if ($withParagraph !== [] && $gGraded === [])<p class="soft">{{ $t($G['none_graded'], ['year' => $year]) }}</p>@endif
                    @foreach ($gGraded as $r)
                        <div class="card mb-2 flex flex-wrap items-center gap-3" data-test="graded-row-{{ $r['id'] }}">
                            <b class="min-w-[8ch]">{{ $r['name'] }}</b>
                            <span class="min-w-0 flex-1 text-[14px]">{{ $t($G['saved_line'], ['total' => $fmt((float) $r['writing']['mark']), 'date' => (string) $r['writing']['saved_at']]) }}</span>
                            <a class="btn" href="{{ $base }}/grade/{{ $r['id'] }}/{{ $year }}">{{ $G['open'] }}</a>
                        </div>
                    @endforeach
                </div>
                @unless ($drafts)
                    <p class="soft text-[13px]">{{ $G['draft_off'] }}</p>
                @endunless
            </div>
        </div>
        <div x-show="tab === 'threads'" x-cloak role="tabpanel">
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $F['threads']['title'] }}<x-tip k="after_threads" /></h2>
    <p class="soft mb-2 text-[13px]">{{ $F['threads']['lead'] }}</p>
    <ul class="list-disc pl-5 text-[13px]">
        @foreach ($threads as $th)
            <li><b>{{ $th['choice'] }}</b> ({{ $th['from'] }}) → {{ $th['comes_back'] }} ({{ $th['returns'] }})</li>
        @endforeach
    </ul>
    <h3 class="mt-4 mb-2 font-bold">{{ $F['threads']['by_team'] }}</h3>
    @foreach ($teams as $r)
        <details class="mb-2" data-test="threads-{{ $r['id'] }}">
            <summary class="cursor-pointer font-semibold">{{ $r['name'] }}</summary>
            @if (count($r['threads']))
                <table class="play-table mt-1">
                    <thead><tr>@foreach ($F['threads']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($r['threads'] as $th)
                            @php $def = collect($F['threads']['list'])->firstWhere('id', $th['id']) ?? []; @endphp
                            <tr>
                                <td>{{ $def['choice'] ?? '' }} ({{ $th['from'] }})</td>
                                <td>{{ $th['value'] }}</td>
                                <td>{{ $def['comes_back'] ?? '' }}</td>
                                <td>{{ $th['returns'] }}</td>
                                <td>{{ $th['seen'] ?? $F['threads']['not_yet'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="soft text-[13px]">{{ $F['threads']['team_none'] }}</p>
            @endif
        </details>
    @endforeach

        </div>
    </div>
