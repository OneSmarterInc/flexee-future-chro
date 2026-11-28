@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
<x-site :title="$section['name']" :sub="$F['board'].' · '.$section['name']">
    <x-slot:bar>
        <form method="GET" class="ml-auto" x-data>
            <select aria-label="{{ $F['classes'] }}" class="rounded-lg border border-[#c9ced4] p-2" x-on:change="window.location = '/faculty/' + $event.target.value">
                @foreach ($classes as $c)
                    <option value="{{ $c['id'] }}" @selected($c['id'] === $section['id'])>{{ $c['name'] }}</option>
                @endforeach
            </select>
        </form>
    </x-slot:bar>

    @include('ashby.staff-nav', ['sectionId' => $section['id'], 'here' => 'board', 'isAdmin' => $isAdmin])
    <h1 class="mb-3 text-3xl font-extrabold">{{ $section['name'] }}</h1>
    @error('board') <p class="error" role="alert">{{ $message }}</p> @enderror

    <div class="card">
        <h2 class="mb-1 text-xl font-bold">{{ $F['future']['title'] }}</h2>
        <p class="soft mb-2">{{ $F['future']['lead'] }}</p>
        @if ($section['future'])
            <p class="mb-2"><b>{{ $t($section['future_drawn'] ? $F['future']['drawn'] : $F['future']['chosen'], ['future' => $F['future']['names'][$section['future']]]) }}</b>
                <span class="soft">{{ $F['future']['notes'][$section['future']] }}</span></p>
        @else
            <p class="error mb-2">{{ $F['future']['none'] }}</p>
        @endif
        @if ($section['future_locked'])
            <p class="soft text-[13px]">{{ $F['future']['locked'] }}</p>
        @else
            <form method="POST" action="{{ $base }}/future" class="flex flex-wrap gap-2">
                @csrf
                @foreach ($futures as $f)
                    <button name="future" value="{{ $f }}" @class(['btn', 'btn-main' => $section['future'] === $f])>{{ $F['future']['choose'] }}: {{ $F['future']['names'][$f] }}</button>
                @endforeach
                <button name="future" value="draw" class="btn">{{ $F['future']['draw'] }}</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2 class="mb-1 text-xl font-bold">{{ $F['calendar']['title'] }} · {{ $F['calendar']['format'][$section['format']] }}</h2>
        <p class="soft mb-3 text-[13px]">{{ $t($F['calendar']['lead'], ['timezone' => $section['timezone']]) }}</p>
        <form method="POST" action="{{ $base }}/calendar/fill" class="mb-3 flex flex-wrap items-end gap-2">
            @csrf
            <label class="field">{{ $F['calendar']['first'] }}
                <input type="datetime-local" name="first" value="{{ $calendar[2027]['opens_at'] ?? '' }}" required>
            </label>
            <button class="btn">{{ $F['calendar']['fill'] }}</button>
        </form>
        <form method="POST" action="{{ $base }}/calendar">
            @csrf
            <div class="overflow-x-auto">
                <table class="play-table">
                    <thead><tr>@foreach ($F['calendar']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($years as $y)
                            <tr>
                                <td>{{ $y['year'] }}</td>
                                <td><input type="datetime-local" class="rounded-lg border border-[#c9ced4] p-2" name="years[{{ $y['year'] }}][opens_at]" value="{{ $calendar[$y['year']]['opens_at'] ?? '' }}" aria-label="{{ $F['calendar']['opens'] }} {{ $y['year'] }}"></td>
                                <td><input type="datetime-local" class="rounded-lg border border-[#c9ced4] p-2" name="years[{{ $y['year'] }}][closes_at]" value="{{ $calendar[$y['year']]['closes_at'] ?? '' }}" aria-label="{{ $F['calendar']['closes'] }} {{ $y['year'] }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <input type="hidden" name="auto_run" value="0">
            <label class="my-2 flex items-center gap-2 text-[13px]"><input type="checkbox" name="auto_run" value="1" @checked($section['auto_run'])> {{ $F['calendar']['auto_run'] }}</label>
            <p class="soft mb-2 text-[13px]">{{ $F['calendar']['auto_note'] }}</p>
            <button class="btn btn-main">{{ $F['calendar']['save'] }}</button>
        </form>
    </div>

    <div class="card">
        <h2 class="mb-1 text-xl font-bold">{{ $F['ai']['title'] }}</h2>
        <p class="soft mb-2 text-[13px]">{{ $ai['available'] ? $F['ai']['lead'] : $F['ai']['server_off'] }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($ai['features'] as $f)
                <form method="POST" action="{{ $base }}/ai">
                    @csrf
                    <input type="hidden" name="feature" value="{{ $f['id'] }}">
                    <input type="hidden" name="on" value="{{ $f['on'] ? 0 : 1 }}">
                    <button @class(['btn', 'btn-main' => $f['on']]) aria-pressed="{{ $f['on'] ? 'true' : 'false' }}">{{ $F['ai']['features'][$f['id']] }}: {{ $f['on'] ? $F['ai']['on'] : $F['ai']['off'] }}</button>
                </form>
            @endforeach
        </div>
    </div>

    <nav class="my-4 flex flex-wrap gap-2" aria-label="Years">
        @foreach ($years as $y)
            <a href="{{ $base }}/{{ $y['year'] }}" @class(['btn gap-2', 'btn-main' => $y['year'] === $year])>{{ $y['year'] }}
                <span @class(['pill text-[#101418]', 'pill-on' => $y['state'] === 'open'])>{{ $F['year'][$y['state']] }}</span></a>
        @endforeach
    </nav>

    <div class="card flex flex-wrap items-center gap-3">
        @if ($state === 'not_open')
            <form method="POST" action="{{ $base }}/years/{{ $year }}/open">
                @csrf
                <button class="btn btn-main" @disabled(! $section['future'])>{{ $t($F['year']['open_button'], ['year' => $year]) }}</button>
            </form>
        @elseif ($state === 'open')
            <form method="POST" action="{{ $base }}/years/{{ $year }}/close">
                @csrf
                <button class="btn btn-main">{{ $t($F['year']['close_button'], ['year' => $year]) }}</button>
            </form>
        @endif
        <span class="soft text-[13px]">{{ $state === 'open' ? $F['year']['close_note'] : $t($F['year']['open_note'], ['year' => $year]) }}</span>
    </div>

    <livewire:ashby.board-teams :section-id="$section['id']" :year="$year" />

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($F['ai']['reading_title'], ['year' => $year]) }}</h2>
    @if ($ai['reading']['reading'] ?? null)
        <p class="mb-2">{{ $ai['reading']['reading'] }}</p>
    @elseif ($ai['reading']['reading_note'] ?? null)
        <p class="soft mb-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $ai['reading']['reading_note']]) }}</p>
    @endif
    @if ($ai['available'] && $aiOn('reading'))
        <form method="POST" action="{{ $base }}/years/{{ $year }}/reading">
            @csrf
            <button class="btn" title="{{ $t($F['ai']['reading_wait'], ['year' => $year]) }}" @disabled(collect($teams)->contains(fn ($r) => $r['status'] !== 'confirmed'))>
                {{ ($ai['reading']['reading'] ?? null) ? $F['ai']['reading_again'] : $F['ai']['reading_button'] }}</button>
        </form>
    @endif

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $F['threads']['title'] }}</h2>
    <p class="soft mb-2 text-[13px]">{{ $F['threads']['lead'] }}</p>
    <ul class="list-disc pl-5 text-[13px]">
        @foreach ($threads as $th)
            <li><b>{{ $th['choice'] }}</b> ({{ $th['from'] }}) → {{ $th['comes_back'] }} ({{ $th['returns'] }})</li>
        @endforeach
    </ul>

    @if ($year === $lastYear)
        <h2 class="mt-7 mb-2 text-xl font-bold">{{ $F['replay']['title'] }}</h2>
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
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="soft mt-2 text-[13px]">{{ $F['replay']['reference'] }}:
                @foreach ($replay['reference'] as $k => $v){{ $F['reference_names'][$k] }} {{ number_format((float) $v, 1) }} · @endforeach</p>
        @else
            <p class="soft">{{ $F['replay']['waiting'] }}</p>
        @endif

        <h2 class="mt-7 mb-2 text-xl font-bold">{{ $F['ai']['debrief_title'] }}</h2>
        @if ($ai['debrief']['text'])
            <p class="mb-2 whitespace-pre-line">{{ $ai['debrief']['text'] }}</p>
        @elseif ($ai['debrief']['note'])
            <p class="soft mb-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $ai['debrief']['note']]) }}</p>
        @endif
        @if ($replay && $ai['available'] && $aiOn('debrief'))
            <form method="POST" action="{{ $base }}/debrief">
                @csrf
                <button class="btn">{{ $ai['debrief']['text'] ? $F['ai']['debrief_again'] : $F['ai']['debrief_button'] }}</button>
            </form>
        @endif
    @endif

    @if (! empty($tour))
        @include('ashby.tour', ['name' => 'instructor', 'steps' => $tour, 'words' => $tourWords])
    @endif
</x-site>
