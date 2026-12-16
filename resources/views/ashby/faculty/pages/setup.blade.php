@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
    <div class="card my-0">
        <h2 id="future" class="mb-1 scroll-mt-24 text-xl font-bold">{{ $F['future']['title'] }}<x-tip k="setup_future" /></h2>
        <p class="soft mb-2">{{ $F['future']['lead'] }}</p>
        @if ($section['future'] && ! $section['show_future'])
            <p class="mb-2" data-test="future-hidden"><b>{{ $F['future']['drawn_hidden'] }}</b></p>
            <button type="button" class="btn mb-2" onclick="document.getElementById('show-future').showModal()">{{ $F['future']['show'] }}</button>
            <dialog id="show-future" class="pop" data-test="show-future-pop">
                <form method="POST" action="{{ $base }}/future/show" class="grid gap-3">
                    @csrf
                    <h2 class="text-lg font-bold">{{ $F['future']['show_pop']['title'] }}</h2>
                    <p>{{ $F['future']['show_pop']['body'] }}</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn" onclick="this.closest('dialog').close()">{{ $F['future']['show_pop']['no'] }}</button>
                        <button class="btn btn-main">{{ $F['future']['show_pop']['yes'] }}</button>
                    </div>
                </form>
            </dialog>
        @elseif ($section['future'])
            <p class="mb-2"><b>{{ $t($section['future_drawn'] ? $F['future']['drawn'] : $F['future']['chosen'], ['future' => $F['future']['names'][$section['future']]]) }}</b>
                <span class="soft">{{ $F['future']['notes'][$section['future']] }}</span></p>
        @else
            <p class="soft mb-2"><b>{{ $F['future']['none'] }}</b></p>
        @endif
        @if ($section['future_seen'])
            <p class="soft text-[13px]" data-test="future-seen">{{ $t($F['future']['seen'], ['date' => $section['future_seen']]) }}</p>
        @endif
        @if ($section['future_locked'])
            <p class="soft text-[13px]">{{ $F['future']['locked'] }}</p>
        @else
            <form method="POST" action="{{ $base }}/future">
                @csrf
                <fieldset class="mb-3 flex flex-col gap-2">
                    <legend class="sr-only">{{ $F['future']['title'] }}</legend>
                    @foreach ([...$futures, 'draw'] as $f)
                        <label class="flex items-start gap-2">
                            <input type="radio" name="future" value="{{ $f }}" class="mt-1" @checked($section['future_drawn'] ? $f === 'draw' : $section['future'] === $f) required>
                            <span><b>{{ $f === 'draw' ? $F['future']['draw'] : $F['future']['names'][$f] }}.</b> {{ $F['future']['means'][$f] }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <button class="btn btn-main">{{ $F['future']['choose'] }}</button>
            </form>
        @endif
    </div>

    <div class="card my-0" data-test="guided">
        <h2 id="guided" class="mb-1 scroll-mt-24 text-xl font-bold">{{ $F['guided']['title'] }}<x-tip k="setup_guided" /></h2>
        <p class="soft mb-2">{{ $F['guided']['lead'] }}</p>
        <p class="mb-2 text-[14px]">{{ $F['guided']['use_for'] }}</p>
        <p class="mb-2"><b>{{ $section['guided'] ? $F['guided']['on'] : $F['guided']['off'] }}</b></p>
        @if ($section['future_locked'])
            <p class="soft text-[13px]">{{ $F['guided']['locked'] }}</p>
        @else
            <form method="POST" action="{{ $base }}/guided">
                @csrf
                <button name="guided" value="{{ $section['guided'] ? 0 : 1 }}" class="btn">{{ $section['guided'] ? $F['guided']['turn_off'] : $F['guided']['turn_on'] }}</button>
            </form>
        @endif
    </div>

    </div>

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
    <div class="card my-0">
        <h2 id="calendar" class="mb-1 scroll-mt-24 text-xl font-bold">{{ $F['calendar']['title'] }} · {{ $F['calendar']['format'][$section['format']] }}<x-tip k="setup_calendar" /></h2>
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

    <div class="card my-0">
        <h2 id="ai-help" class="mb-1 scroll-mt-24 text-xl font-bold">{{ $F['ai']['title'] }}<x-tip k="setup_ai" /></h2>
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

    </div>

    @php($RS = $words['readings']['setup'])
    @php($RL = $words['readings']['lists'])
    <div class="card mt-4" data-test="setup-readings">
        <h2 id="readings" class="mb-1 scroll-mt-24 text-xl font-bold">{{ $RS['title'] }}<x-tip k="setup_readings" /></h2>
        <p class="soft mb-3">{{ $RS['lead'] }}</p>
        @foreach (\App\Ashby\Game\Readings::LISTS as $list)
            <h3 class="mt-3 mb-1 font-bold">{{ $RL[$list]['title'] }}</h3>
            <ul class="grid gap-2 pl-0">
                @foreach (array_filter($readings ?? [], fn ($r) => $r['list'] === $list) as $r)
                    <li class="flex list-none flex-wrap items-start justify-between gap-2 border-b border-[#e3e6ea] pb-2">
                        <div class="min-w-0 flex-1">
                            <a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" @class(['font-semibold underline', 'opacity-50' => $r['hidden']])>{{ $r['title'] }}</a>
                            @if ($r['hidden'])<span class="pill">{{ $RS['hidden'] }}</span>@endif
                            @if ($r['added'])<span class="pill">{{ $RS['added'] }}</span>@endif
                            <div class="soft text-[13px]">{{ $r['source'] }}@if ($r['when'] !== '') · {{ $r['when'] }}@endif · {{ $r['year'] ? $r['year'] : ($words['readings']['points'][$r['safe_from']] ?? '') }}</div>
                            <div class="text-[13px]">{{ $r['why'] }}</div>
                        </div>
                        <form method="POST" action="{{ $base }}/readings" class="flex flex-wrap gap-1">
                            @csrf
                            <input type="hidden" name="id" value="{{ $r['id'] }}">
                            <button class="btn min-h-8 px-2 py-1 text-xs" name="action" value="up">{{ $RS['up'] }}</button>
                            <button class="btn min-h-8 px-2 py-1 text-xs" name="action" value="down">{{ $RS['down'] }}</button>
                            <button class="btn min-h-8 px-2 py-1 text-xs" name="action" value="{{ $r['hidden'] ? 'show' : 'hide' }}">{{ $r['hidden'] ? $RS['show'] : $RS['hide'] }}</button>
                            @if ($r['added'])<button class="btn btn-danger min-h-8 px-2 py-1 text-xs" name="action" value="remove">{{ $RS['remove'] }}</button>@endif
                        </form>
                    </li>
                @endforeach
            </ul>
        @endforeach
        <h3 class="mt-4 mb-1 font-bold">{{ $RS['add_title'] }}</h3>
        <form method="POST" action="{{ $base }}/readings" class="fields">
            @csrf
            <input type="hidden" name="action" value="add">
            <label class="field">{{ $RS['fields']['title'] }}<input name="title" required maxlength="200"></label>
            <label class="field">{{ $RS['fields']['source'] }}<input name="source" required maxlength="120"></label>
            <label class="field">{{ $RS['fields']['when'] }}<input name="when" maxlength="40"></label>
            <label class="field">{{ $RS['fields']['url'] }}<input name="url" type="url" required maxlength="500" placeholder="https://"></label>
            <label class="field">{{ $RS['fields']['why'] }}<input name="why" required maxlength="300"></label>
            <label class="field">{{ $RS['fields']['list'] }}
                <select name="list">@foreach (\App\Ashby\Game\Readings::ADDABLE as $list)<option value="{{ $list }}">{{ $RL[$list]['title'] }}</option>@endforeach</select>
            </label>
            <button class="btn btn-main">{{ $RS['add'] }}</button>
        </form>
    </div>
