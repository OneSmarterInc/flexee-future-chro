@php
    $F = $words['faculty'];
    $SS = $F['setup_summary'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $RS = $words['readings']['setup'];
    $RL = $words['readings']['lists'];
    $allReadings = $readings ?? [];
    $hiddenCount = count(array_filter($allReadings, fn ($r) => $r['hidden']));
    $aiCount = count(array_filter($ai['features'], fn ($f) => $f['on']));
    $timed = count(array_filter($years, fn ($y) => ! empty($calendar[$y['year']]['opens_at'])));

    // One line per part of the page, for the summary row at the top.
    $futureStatus = ! $section['future'] ? $SS['future_none']
        : (! $section['show_future'] ? $SS['future_hidden']
        : ($section['future_drawn'] ? $SS['future_drawn'].': '.$F['future']['names'][$section['future']] : $F['future']['names'][$section['future']]));
    $summary = [
        ['future', $F['future']['title'], $futureStatus, (bool) $section['future'], 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20'],
        ['guided', $F['guided']['title'], $section['guided'] ? $SS['on'] : $SS['off'], true, 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5'],
        ['calendar', $F['calendar']['title'], $timed === count($years) ? $SS['calendar_set'] : ($timed > 0 ? $SS['calendar_part'] : $SS['calendar_none']), $timed === count($years), 'M3 5h18v16H3zM16 3v4M8 3v4M3 10h18'],
        ['ai-help', $F['ai']['title'], $t($SS['ai'], ['on' => $aiCount, 'total' => count($ai['features'])]), true, 'M12 3l1.9 5.8L20 10l-6.1 1.2L12 17l-1.9-5.8L4 10l6.1-1.2zM19 17l.8 2.2L22 20l-2.2.8L19 23l-.8-2.2L16 20l2.2-.8z'],
        ['readings', $RS['title'], $t($SS['readings'], ['shown' => count($allReadings) - $hiddenCount, 'hidden' => $hiddenCount]), true, 'M2 4h7a3 3 0 0 1 3 3v14a2 2 0 0 0-2-2H2zM22 4h-7a3 3 0 0 0-3 3v14a2 2 0 0 1 2-2h8z'],
    ];
    $icon = fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    $icons = collect($summary)->mapWithKeys(fn ($s) => [$s[0] => $s[4]])->all();
@endphp
    {{-- RW-D62: the page's sections, now as a row of tiles that also say where each part stands. --}}
    <nav class="mb-4 grid gap-2 sm:grid-cols-3 xl:grid-cols-5" data-test="page-contents" aria-label="{{ $F['contents']['label'] }}">
        @foreach ($summary as [$anchor, $label, $status, $ok, $d])
            <a href="#{{ $anchor }}" class="sum-tile">
                <span @class(['sum-icon', 'is-ok' => $ok])>{!! $icon($d) !!}</span>
                <span class="min-w-0">
                    <span class="block text-[12px] font-semibold tracking-wide text-[#5b6770] uppercase">{{ $label }}</span>
                    <span class="block truncate text-[14px] font-semibold">{{ $status }}</span>
                </span>
            </a>
        @endforeach
    </nav>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
    <section class="card sec my-0">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($icons['future']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 id="future" class="scroll-mt-24 text-lg font-bold">{{ $F['future']['title'] }}<x-tip k="setup_future" /></h2>
                <p class="soft text-[13px]">{{ $F['future']['lead'] }}</p>
            </div>
            @if ($section['future_locked'])<span class="pill">{{ $SS['locked'] }}</span>@endif
        </header>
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
            <p class="sec-status"><b>{{ $t($section['future_drawn'] ? $F['future']['drawn'] : $F['future']['chosen'], ['future' => $F['future']['names'][$section['future']]]) }}</b>
                <span class="soft">{{ $F['future']['notes'][$section['future']] }}</span></p>
        @else
            <p class="sec-status sec-warn"><b>{{ $F['future']['none'] }}</b></p>
        @endif
        @if ($section['future_seen'])
            <p class="soft mb-2 text-[13px]" data-test="future-seen">{{ $t($F['future']['seen'], ['date' => $section['future_seen']]) }}</p>
        @endif
        @if ($section['future_locked'])
            <p class="soft text-[13px]">{{ $F['future']['locked'] }}</p>
        @else
            <form method="POST" action="{{ $base }}/future">
                @csrf
                <fieldset class="mb-3 grid gap-2 sm:grid-cols-2">
                    <legend class="sr-only">{{ $F['future']['title'] }}</legend>
                    @foreach ([...$futures, 'draw'] as $f)
                        <label class="choice">
                            <input type="radio" name="future" value="{{ $f }}" class="mt-1 accent-[#2fb67c]" @checked($section['future_drawn'] ? $f === 'draw' : $section['future'] === $f) required>
                            <span><b class="block">{{ $f === 'draw' ? $F['future']['draw'] : $F['future']['names'][$f] }}.</b> <span class="text-[13px] text-[#4a5560]">{{ $F['future']['means'][$f] }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
                <button class="btn btn-main">{{ $F['future']['choose'] }}</button>
            </form>
        @endif
    </section>

    <section class="card sec my-0" data-test="guided">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($icons['guided']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 id="guided" class="scroll-mt-24 text-lg font-bold">{{ $F['guided']['title'] }}<x-tip k="setup_guided" /></h2>
            </div>
            <span @class(['pill', 'pill-done' => $section['guided']])>{{ $section['guided'] ? $SS['on'] : $SS['off'] }}</span>
        </header>
        <p class="mb-2 text-[14px]">{{ $F['guided']['lead'] }}</p>
        <p class="sec-note">{{ $F['guided']['use_for'] }}</p>
        <div class="flex flex-wrap items-center gap-3">
            <b class="text-[14px]">{{ $section['guided'] ? $F['guided']['on'] : $F['guided']['off'] }}</b>
            @if ($section['future_locked'])
                <p class="soft text-[13px]">{{ $F['guided']['locked'] }}</p>
            @else
                <form method="POST" action="{{ $base }}/guided">
                    @csrf
                    <button name="guided" value="{{ $section['guided'] ? 0 : 1 }}" class="btn">{{ $section['guided'] ? $F['guided']['turn_off'] : $F['guided']['turn_on'] }}</button>
                </form>
            @endif
        </div>
    </section>
    </div>

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
    <section class="card sec my-0">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($icons['calendar']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 id="calendar" class="scroll-mt-24 text-lg font-bold">{{ $F['calendar']['title'] }} · {{ $F['calendar']['format'][$section['format']] }}<x-tip k="setup_calendar" /></h2>
                <p class="soft text-[13px]">{{ $t($F['calendar']['lead'], ['timezone' => $section['timezone']]) }}</p>
            </div>
        </header>
        <form method="POST" action="{{ $base }}/calendar/fill" class="sec-band mb-3 flex flex-wrap items-end gap-2">
            @csrf
            <label class="field mb-0">{{ $F['calendar']['first'] }}
                <input type="datetime-local" name="first" value="{{ $calendar[2027]['opens_at'] ?? '' }}" required>
            </label>
            <button class="btn">{{ $F['calendar']['fill'] }}</button>
        </form>
        <form method="POST" action="{{ $base }}/calendar">
            @csrf
            <div class="overflow-x-auto rounded-lg border border-[#e3e7ea]">
                <table class="play-table my-0">
                    <thead><tr>@foreach ($F['calendar']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($years as $y)
                            <tr>
                                <td class="font-semibold">{{ $y['year'] }}</td>
                                <td><input type="datetime-local" class="rounded-lg border border-[#c9ced4] p-2" name="years[{{ $y['year'] }}][opens_at]" value="{{ $calendar[$y['year']]['opens_at'] ?? '' }}" aria-label="{{ $F['calendar']['opens'] }} {{ $y['year'] }}"></td>
                                <td><input type="datetime-local" class="rounded-lg border border-[#c9ced4] p-2" name="years[{{ $y['year'] }}][closes_at]" value="{{ $calendar[$y['year']]['closes_at'] ?? '' }}" aria-label="{{ $F['calendar']['closes'] }} {{ $y['year'] }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <input type="hidden" name="auto_run" value="0">
            <label class="mt-3 mb-1 flex items-center gap-2 text-[14px]"><input type="checkbox" name="auto_run" value="1" class="accent-[#2fb67c]" @checked($section['auto_run'])> {{ $F['calendar']['auto_run'] }}</label>
            <p class="soft mb-3 text-[13px]">{{ $F['calendar']['auto_note'] }}</p>
            <button class="btn btn-main">{{ $F['calendar']['save'] }}</button>
        </form>
    </section>

    <section class="card sec my-0">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($icons['ai-help']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 id="ai-help" class="scroll-mt-24 text-lg font-bold">{{ $F['ai']['title'] }}<x-tip k="setup_ai" /></h2>
                <p class="soft text-[13px]">{{ $ai['available'] ? $F['ai']['lead'] : $F['ai']['server_off'] }}</p>
            </div>
            <span class="pill">{{ $t($SS['ai'], ['on' => $aiCount, 'total' => count($ai['features'])]) }}</span>
        </header>
        <ul class="divide-y divide-[#eceff1]">
            @foreach ($ai['features'] as $f)
                <li class="flex items-center justify-between gap-3 py-2">
                    <span class="text-[14px]">{{ $F['ai']['features'][$f['id']] }}</span>
                    <form method="POST" action="{{ $base }}/ai">
                        @csrf
                        <input type="hidden" name="feature" value="{{ $f['id'] }}">
                        <input type="hidden" name="on" value="{{ $f['on'] ? 0 : 1 }}">
                        <button @class(['switch', 'is-on' => $f['on']]) role="switch" aria-checked="{{ $f['on'] ? 'true' : 'false' }}" aria-pressed="{{ $f['on'] ? 'true' : 'false' }}" aria-label="{{ $F['ai']['features'][$f['id']] }}">
                            <span class="switch-track"><span class="switch-knob"></span></span>
                            <span class="w-6 text-[13px] font-semibold">{{ $f['on'] ? $F['ai']['on'] : $F['ai']['off'] }}</span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
    </div>

    <section class="card sec mt-4" data-test="setup-readings">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($icons['readings']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 id="readings" class="scroll-mt-24 text-lg font-bold">{{ $RS['title'] }}<x-tip k="setup_readings" /></h2>
                <p class="soft text-[13px]">{{ $RS['lead'] }}</p>
            </div>
        </header>
        <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="flex flex-col gap-3">
                @foreach (\App\Ashby\Game\Readings::LISTS as $list)
                    @php($inList = array_filter($allReadings, fn ($r) => $r['list'] === $list))
                    <details class="read-group" open>
                        <summary class="read-group-head">
                            <span class="font-bold">{{ $RL[$list]['title'] }}</span>
                            <span class="pill">{{ count($inList) === 1 ? $SS['readings_one'] : $t($SS['readings_count'], ['count' => count($inList)]) }}</span>
                        </summary>
                        <ul class="divide-y divide-[#eceff1]">
                            @foreach ($inList as $r)
                                <li class="flex flex-wrap items-start justify-between gap-3 px-3 py-2.5">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" @class(['font-semibold hover:underline', 'opacity-50' => $r['hidden']])>{{ $r['title'] }}</a>
                                        @if ($r['hidden'])<span class="pill">{{ $RS['hidden'] }}</span>@endif
                                        @if ($r['added'])<span class="pill">{{ $RS['added'] }}</span>@endif
                                        <div class="soft text-[12.5px]">{{ $r['source'] }}@if ($r['when'] !== '') · {{ $r['when'] }}@endif · {{ $r['year'] ? $r['year'] : ($words['readings']['points'][$r['safe_from']] ?? '') }}</div>
                                        <div class="text-[13px] text-[#4a5560]">{{ $r['why'] }}</div>
                                    </div>
                                    <form method="POST" action="{{ $base }}/readings" class="btn-group">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $r['id'] }}">
                                        <button name="action" value="up">{{ $RS['up'] }}</button>
                                        <button name="action" value="down">{{ $RS['down'] }}</button>
                                        <button name="action" value="{{ $r['hidden'] ? 'show' : 'hide' }}">{{ $r['hidden'] ? $RS['show'] : $RS['hide'] }}</button>
                                        @if ($r['added'])<button class="text-[#b42318]" name="action" value="remove">{{ $RS['remove'] }}</button>@endif
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </div>
            <div class="sec-band self-start xl:sticky xl:top-20">
                <h3 class="mb-2 font-bold">{{ $RS['add_title'] }}</h3>
                <form method="POST" action="{{ $base }}/readings" class="grid gap-2">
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
                    <button class="btn btn-main mt-1">{{ $RS['add'] }}</button>
                </form>
            </div>
        </div>
    </section>
