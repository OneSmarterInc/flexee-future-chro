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
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($F['ai']['reading_title'], ['year' => $year]) }}</h2>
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
            @php $M = $F['marks']; $withParagraph = array_values(array_filter($teams, fn ($r) => trim((string) $r['paragraph']) !== '')); @endphp
            <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($M['title'], ['year' => $year]) }}</h2>
            <p class="soft mb-3 text-[13px]">{{ $M['lead'] }}</p>
            <div class="card mb-3 text-[14px]" data-test="rubric">
                <p class="mb-1 font-bold">{{ $M['rubric_title'] }}</p>
                <ul class="list-disc pl-5">@foreach ($M['rubric'] as $r)<li>{{ $r }}</li>@endforeach</ul>
            </div>
            @forelse ($withParagraph as $r)
                @php $w = $r['writing']; @endphp
                <form method="POST" action="{{ $base }}/teams/{{ $r['id'] }}/years/{{ $year }}/mark" class="card mb-3" data-test="mark-{{ $r['id'] }}"
                    x-data="{ score: @js($w['score'] === null ? '' : (string) $w['score']), note: @js((string) $w['note']) }" x-data="{ sending: false }" x-on:submit="sending = true">
                    @csrf
                    <h3 class="mb-1 font-bold">{{ $r['name'] }}
                        <span class="soft ml-2 text-[13px] font-normal">{{ $w['mark'] === null ? $M['unmarked'] : $t($M['mark_line'], ['mark' => $w['mark']]) }}</span></h3>
                    <p class="mb-1"><b>{{ $M['paragraph'] }}:</b> {{ $r['paragraph'] }}</p>
                    @if ($r['feedback'])
                        <p class="mb-2 text-[13px]"><b>{{ $M['reply'] }}:</b> {{ $r['feedback'] }}</p>
                    @endif
                    <div class="flex flex-wrap items-end gap-3">
                        <label class="field">{{ $M['score'] }}
                            <input type="number" name="score" min="0" max="10" x-model="score" class="w-24" data-test="score-{{ $r['id'] }}"></label>
                        <label class="field">{{ $M['adjustment'] }}
                            <input type="number" name="adjustment" min="-10" max="10" value="{{ $w['adjustment'] }}" class="w-24" data-test="adjustment-{{ $r['id'] }}"></label>
                    </div>
                    <label class="field mt-2">{{ $M['note'] }}
                        <textarea name="note" rows="2" maxlength="1000" x-model="note" data-test="note-{{ $r['id'] }}"></textarea></label>
                    @foreach (['score', 'adjustment', 'note'] as $field) @error($field)<p class="error">{{ $message }}</p>@enderror @endforeach
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <button class="btn btn-main" data-test="save-{{ $r['id'] }}">{{ $M['save'] }}</button>
                        @if ($ai['available'] && $aiOn('marking'))
                            <button class="btn" formaction="{{ $base }}/teams/{{ $r['id'] }}/years/{{ $year }}/mark/draft" formnovalidate data-test="draft-{{ $r['id'] }}">{{ $w['draft'] || $w['draft_note'] ? $M['draft_again'] : $M['draft_button'] }}</button>
                            <span x-show="sending" x-cloak><x-wait-dots /></span>
                        @endif
                    </div>
                    @if ($w['draft'])
                        <div class="mt-2 rounded border border-[#d7dbe0] p-2 text-[13px]" data-test="draft-text-{{ $r['id'] }}">
                            <p class="mb-1 font-semibold">{{ $M['draft_title'] }} {{ $t($M['draft_line'], ['score' => $w['draft']['score']]) }}</p>
                            <p class="mb-1">{{ $w['draft']['reason'] }}</p>
                            <button type="button" class="btn" x-on:click="score = '{{ $w['draft']['score'] }}'; note = @js($w['draft']['reason'])">{{ $M['use_draft'] }}</button>
                        </div>
                    @elseif ($w['draft_note'])
                        <p class="soft mt-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $w['draft_note']]) }}</p>
                    @endif
                </form>
            @empty
                <p class="soft">{{ $t($M['empty'], ['year' => $year]) }}</p>
            @endforelse
            @unless ($ai['available'] && $aiOn('marking'))
                <p class="soft text-[13px]">{{ $M['draft_off'] }}</p>
            @endunless
        </div>
        <div x-show="tab === 'threads'" x-cloak role="tabpanel">
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $F['threads']['title'] }}</h2>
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
