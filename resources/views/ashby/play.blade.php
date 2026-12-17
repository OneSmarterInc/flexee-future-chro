@php
    $C = $words['common'];
    $K = $words['cards'];
    $R = $words['results'];
    $M = $words['moment'];
    $locked = $confirmed || $viewOnly;
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $money = fn (float $x): string => ($x < 0 ? '−$' : '$').number_format(abs($x) / 1e6, 1).'M';
    // Walk 11 Dec item 16: the dials carry trust, strain, errors and future managers, so only what they don't show stays as a line.
    $factLine = fn (array $f, bool $withProfit): string => implode(' · ', array_filter([
        $withProfit ? $money((float) $f['profit']).' '.$R['figures']['profit'] : null,
        $money((float) $f['revenue']).' '.$R['figures']['revenue'],
        number_format(round((float) $f['headcount'])).' '.$R['figures']['headcount'],
        (float) ($f['stalled'] ?? 0) >= 1 ? number_format(round((float) $f['stalled'])).' '.$R['figures']['stalled'] : null,
    ]));
    $stepUrl = fn (int $i): string => request()->fullUrlWithQuery(['step' => $i, 'person' => null]);
    // Steps 3 and 4 hold a form; moving off them saves it first, as the old page did.
    $formStep = ! $locked && in_array($step, [2, 3], true);
    $action = $step === 2 ? url("/play/{$year}/moment") : url("/play/{$year}/cards");
    $sets = $M['sets'] ?? null;
    // Walk 11 Dec item 28: nothing is picked for the team until it has answered this year's request.
    $choice = $sets && ($moment !== null || $locked) ? (string) ($cards[$sets] ?? '') : '';
    $nextEntry = collect($years)->first(fn ($y) => $y['year'] > $year);
    $nextDecision = $nextEntry['year'] ?? null;
    $nextOpen = (bool) ($nextEntry['open'] ?? false);
    $lastYear = collect($years)->last()['year'] ?? $year;
    $handover = $year === $lastYear && count($years) > 3;
    $yesNo = $K['chro']['yes_no'];
    // RW-D42: the dials show the year as it starts until Results; the first year compares with the start of 2027.
    $dialsBefore = $standingBefore ?? ($standing ? \App\Ashby\Game\Dials::START : null);
    // RW-D68: one strip, on every step. Results shows the end of the year; every other step the start.
    $stripEnd = $step === 4 && ! empty($results['years']);
    if ($stripEnd) {
        $stripRan = $results['years'];
        $stripNow = end($stripRan);
        $stripBefore = count($stripRan) > 1 ? $stripRan[count($stripRan) - 2] : ($standing ?? array_merge(\App\Ashby\Game\Dials::START, isset($results['why']) ? ['profit' => (float) $results['why']['from']] : []));
    }
    // The five steps sit in the left menu for a participant; staff rehearsing keep them under the top bar.
    $stepsInMenu = ! (auth()->user()?->isFaculty() || auth()->user()?->isAdmin());
@endphp
<x-site :title="(string) $year" :sub="$C['company'].' · '.$year" here="year">
    <x-slot:bar>
        {{-- Walk 11 Dec item 9: a long list of roles is cut off with the full text on hover, so the page never runs wider than the screen. --}}
        @php $seatText = $team['seats'] !== [] ? \App\Ashby\Game\Seats::label($team['seats'], $C['seats'], $C['seats_all'], $C['seats_none']) : ''; @endphp
        {{-- Your team and class are in the menu, so the bar shows only your role (17 Dec clean-up). --}}
        <div class="soft ml-auto min-w-0 max-w-[min(60ch,55vw)] truncate text-sm" data-test="bar-who" title="{{ trim(($person['name'] !== '' ? $person['name'].' · ' : '').$person['class'].' · '.$team['name'].($seatText !== '' ? ' · '.$seatText : '')) }}">
            @if ($seatText !== '')<span class="pill">{{ $seatText }}</span>@endif
            @if ($team['rehearsal']) <a href="{{ $team['rehearsal'] }}">{{ $C['rehearsal']['back'] }}</a> · <span class="pill">{{ $C['rehearsal']['note'] }}</span>@endif
            @if (! empty($team['staff_real'])) <span class="pill" data-test="playing-real">{{ $t($C['rehearsal']['real'], ['team' => $team['name']]) }}</span>@endif
        </div>
        {{-- Item 54: the minutes left live in the band on the meeting step, not up here too. --}}
        @unless ($viewOnly)
            <a href="/help" class="soft text-sm" data-tour="help">{{ $C['help'] }}</a>
        @endunless
    </x-slot:bar>
    @if ($stepsInMenu)
        {{-- The five steps sit in the left menu under This year, as the Marketing portal's quarter screens do. --}}
        <x-slot:menu>
            <nav class="play-steps" aria-label="Steps" data-tour="steps">
            @foreach ($C['steps'] as $i => $s)
                @php $cls = ['play-step', 'on' => $i === $step, 'is-past' => $i < $step]; @endphp
                @if ($i === 4 && ! $confirmed)
                    <span class="play-step disabled" aria-disabled="true"><span class="play-step-n">{{ $i + 1 }}</span><span>{{ $s }}</span></span>
                @elseif ($formStep)
                    <button form="step-form" name="to_step" value="{{ $i }}" @class($cls) @if ($i === $step) aria-current="step" @endif><span class="play-step-n">{{ $i + 1 }}</span><span>{{ $s }}</span></button>
                @else
                    <a wire:navigate href="{{ $stepUrl($i) }}" @class($cls) @if ($i === $step) aria-current="step" @endif><span class="play-step-n">{{ $i + 1 }}</span><span>{{ $s }}</span></a>
                @endif
            @endforeach
        </nav>
        </x-slot:menu>
    @endif
    <x-slot:nav>
        {{-- On a phone the menu folds away, so the steps stay under the top bar there too. --}}
        <nav @class(['play-steps', 'md:hidden' => $stepsInMenu]) aria-label="Steps" @unless ($stepsInMenu) data-tour="steps" @endunless>
            @foreach ($C['steps'] as $i => $s)
                @if ($i === 4 && ! $confirmed)
                    <span class="play-step disabled" aria-disabled="true">{{ $i + 1 }}. {{ $s }}</span>
                @elseif ($formStep)
                    <button form="step-form" name="to_step" value="{{ $i }}" @class(['play-step', 'on' => $i === $step])>{{ $i + 1 }}. {{ $s }}</button>
                @else
                    <a wire:navigate href="{{ $stepUrl($i) }}" @class(['play-step', 'on' => $i === $step])>{{ $i + 1 }}. {{ $s }}</a>
                @endif
            @endforeach
        </nav>
        @if ($step >= 0 && $step <= 4)
            {{-- RW-D70: the concern meter as one dark band, edge to edge under the step tabs, fixed with them while the page scrolls. --}}
            <div class="play-band" data-test="dials-pin">
                {{-- Item 53: the band runs edge to edge; the meter inside it keeps to the page's width. --}}
                <div class="play-band-inner">
                @if ($stripEnd)
                    @include('ashby.dials', ['now' => $stripNow, 'before' => $stripBefore, 'mini' => true, 'title' => $t($R['dials']['strip_end'], ['year' => $stripNow['year']])])
                @else
                    @include('ashby.dials', ['now' => $standing, 'before' => $dialsBefore, 'mini' => true, 'title' => $t($R['dials']['strip_start'], ['year' => $year])])
                @endif
                {{-- Item 51: the meeting's minutes at the band's end. The slot is held on every step, so the dials never move. --}}
                <span @class(['play-band-time', 'invisible' => $step !== 1 || $viewOnly]) x-data="{ m: {{ $minutesLeft }} }" x-on:minutes-left.window="m = $event.detail.minutes" x-text="@js($C['table_time']).replace('{minutes}', m)" @if ($step === 1 && ! $viewOnly) data-test="band-time" @else aria-hidden="true" @endif>{{ $t($C['table_time'], ['minutes' => $minutesLeft]) }}</span>
                </div>
            </div>
            @if ($step === 3)
                {{-- RW-D61: jump to each card; a tick once it has saved on this visit. --}}
                {{-- 17 Dec (Vikram's pick, option 2): the jumps are tabs joined to the band; the card in view is underlined. --}}
                <nav class="decide-jump" aria-label="{{ $K['jump']['label'] }}" data-test="decide-jump" x-data="{ done: {}, on: 'forecast' }" x-on:card-saved.window="done[$event.detail.card] = true"
                    x-init="const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) on = e.target.id.replace('card-', ''); }), { rootMargin: '-45% 0px -50% 0px' }); ['forecast', 'governance', 'learning', 'talent', 'chro'].forEach((j) => { const el = document.getElementById('card-' + j); if (el) io.observe(el); });">
                    @foreach (['forecast', 'governance', 'learning', 'talent', 'chro'] as $j)
                        <a href="#card-{{ $j }}" x-bind:class="{ 'is-on': on === '{{ $j }}' }" x-on:click="on = '{{ $j }}'">{{ $K['jump'][$j] }}<span class="decide-jump-tick" x-show="done.{{ $j }}" x-cloak aria-hidden="true">✓</span></a>
                    @endforeach
                </nav>
            @endif
        @endif
    </x-slot:nav>

    <div class="play">
        @unless ($viewOnly)
            <div x-data="{ go: null, year: null, changed: false }" x-init="clearInterval(window.ashbyStatus); window.ashbyStatus = setInterval(async () => { try { const r = await fetch('/play/status?year={{ $year }}&seen={{ $seen }}', { headers: { Accept: 'application/json' } }); const d = await r.json(); go = d.go && d.go !== window.location.pathname ? d.go : null; year = d.year; changed = d.changed; } catch (e) {} }, 30000)">
                <div class="notice flex flex-wrap items-center justify-between gap-3" role="status" x-show="go" x-cloak>
                    <span x-text="year ? @js($C['news']['year_open']).replace('{year}', year) : @js($C['news']['replay_ready'])"></span>
                    <a x-bind:href="go" class="btn btn-main" x-text="year ? @js($C['news']['go_year']).replace('{year}', year) : @js($C['news']['go_replay'])"></a>
                </div>
                <div class="notice flex flex-wrap items-center justify-between gap-3" role="status" x-show="changed" x-cloak>
                    <span>{{ $C['news']['changed'] }}</span>
                    <a href="{{ request()->fullUrl() }}" class="btn">{{ $C['news']['reload'] }}</a>
                </div>
            </div>
        @endunless
        @php
            $SS = $C['seats_set'];
            $seatsOpen = $errors->has('seats') || (bool) session('seats_saved');
        @endphp
        <div x-data="{ seats: @js($seatsOpen) }">
            @if ($step >= 0 && $step <= 4)
                {{-- The step's head: which of the five steps this is, who holds which role, and the step guide in a side panel. --}}
                <div class="step-head" data-test="step-head">
                    <span class="step-head-n" aria-hidden="true">{{ $step + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11.5px] font-semibold tracking-wide text-slate-500 uppercase">{{ $t($C['step_of'], ['n' => $step + 1, 'total' => count($C['steps'])]) }}</p>
                        <p class="text-[15px] font-semibold text-brand">{{ $C['steps'][$step] }}</p>
                    </div>
                    @if (! empty($seatSet))
                        <button type="button" class="btn gap-1.5" x-on:click="seats = ! seats" x-bind:aria-expanded="seats" aria-controls="seat-set" data-test="seat-set-open">
                            <svg class="size-4 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            {{ $SS['title'] }}
                        </button>
                    @endif
                    <x-page-guide :key="'step-'.$step" :guide="$C['page_help']['pages']['step_'.$step]" :labels="$C['page_help']['labels']" :button="$C['page_help']['labels']['step']" />
                </div>
            @endif
            @if (! empty($seatSet))
                <section id="seat-set" class="card mb-3" data-test="seat-set" @if ($step >= 0 && $step <= 4) x-show="seats" @unless ($seatsOpen) x-cloak @endunless @endif>
                    <h2 class="mt-0 mb-1 text-base font-bold">{{ $SS['title'] }}</h2>
                    <p class="soft mb-2 text-[13px]">{{ $SS['lead'] }}</p>
                    @error('seats')<p class="error mb-2 text-[13px]" role="alert">{{ $message }}</p>@enderror
                    @if (session('seats_saved'))<p class="mb-2 text-[13px]" role="status">{{ session('seats_saved') }}</p>@endif
                    @foreach ($seatSet['people'] as $member)
                        <form method="POST" action="/play/{{ $year }}/seats" class="mb-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[14px]">
                            @csrf
                            <input type="hidden" name="person" value="{{ $member['id'] }}">
                            <span>{{ $member['name'] }} ·</span>
                            @foreach (\App\Ashby\Game\Seats::ALL as $s)
                                <label class="flex items-center gap-1">
                                    <input type="checkbox" name="seats[]" value="{{ $s }}" @checked(in_array($s, $member['seats'], true))>
                                    {{ $C['seats'][$s] }}
                                </label>
                            @endforeach
                            <button class="btn">{{ $SS['save'] }}</button>
                        </form>
                    @endforeach
                </section>
            @endif
        </div>
        @if ($viewOnly && ! empty($teaching))
            @php $TN = $teaching['words']; @endphp
            <aside class="card md:float-right md:ml-4 md:w-72" data-test="teaching-note" aria-label="{{ $TN['title'] }}">
                <h2 class="mt-0 mb-1 text-base font-bold">{{ $TN['title'] }}</h2>
                <p class="soft mb-2 text-[13px]">{{ $TN['lead'] }}</p>
                <p class="mb-2 text-[14px]">{{ $teaching['step'] }}</p>
                @foreach ($teaching['lines'] as $line)<p class="mb-1 text-[14px]">{{ $line }}</p>@endforeach
                @if ($teaching['time'])<p class="mb-1 text-[14px]">{{ $teaching['time'] }}</p>@endif
                <a href="{{ $teaching['back'] }}" class="text-[13px] underline">{{ $TN['back'] }}</a>
            </aside>
        @endif
        @if ($step === 0)
            {{-- 1. The year in brief --}}
            @if ($primer)
                <div class="card mb-4" data-test="primer">
                    <h2 class="mt-0">{{ $primer['title'] }}</h2>
                    @foreach ($primer['lines'] as $line)<p>{{ $line }}</p>@endforeach
                </div>
            @endif
            @php
                $O = $C['opening'];
                $yearNo = collect($years)->search(fn ($y) => $y['year'] === $year);
                $yearTotal = count($years);
            @endphp
            @if ($yearNo === 0)
                <div class="card mb-4" data-test="opening">
                    {{-- The first year opens with the job, why and what you do, side by side on a wide screen. --}}
                    <div class="grid gap-x-6 gap-y-3 lg:grid-cols-3">
                        <div>
                            <h2 class="mt-0">{{ $O['job_title'] }}</h2>
                            <p class="mb-0">{{ $O['job'] }}</p>
                        </div>
                        <div class="lg:border-l lg:border-slate-200 lg:pl-6">
                            <h2 class="mt-0">{{ $O['why_title'] }}</h2>
                            <p class="mb-1">{{ $t($O['why_lead'], ['total' => $O['totals'][(string) $yearTotal] ?? $yearTotal]) }}</p>
                            <ol class="mb-0 list-decimal pl-5">@foreach ($O['why'] as $line)<li>{{ $line }}</li>@endforeach</ol>
                        </div>
                        <div class="lg:border-l lg:border-slate-200 lg:pl-6">
                            <h2 class="mt-0">{{ $O['each_title'] }}</h2>
                            <ol class="mb-0 list-decimal pl-5">@foreach ($O['each'] as $line)<li>{{ $line }}</li>@endforeach</ol>
                        </div>
                    </div>
                    <p class="soft mt-3 mb-0 border-t border-slate-200 pt-3 text-[14px]">{{ $O['outside'] }}</p>
                    @if ($readingsCount > 0)
                        <p class="mt-3 mb-0" data-test="opening-readings"><a href="/play/readings" target="_blank" class="underline">{{ $t($words['readings']['open_link'], ['count' => $readingsCount]) }}</a></p>
                    @endif
                </div>
            @elseif ($yearNo !== false)
                <p class="soft" data-test="year-of">{{ $t($C['year_of'], ['n' => $yearNo + 1, 'total' => $yearTotal]) }}</p>
            @endif
            <h1>{{ $words['brief']['title'] }}</h1>
            @if ($yearMinutes)
                <p class="soft">{{ $term ? $C['brief_time_term'] : $t($C['brief_time'], ['minutes' => $yearMinutes]) }}</p>
            @endif
            <div class="card mb-4" data-test="brief">
                @foreach ($words['brief']['paragraphs'] as $p)
                    <p>{{ $p }}</p>
                @endforeach
                @if (! empty($words['brief']['figures']))
                    <div class="play-kpis mb-0">
                        @foreach ($words['brief']['figures'] as $f)
                            <div class="play-kpi"><b>{{ $f[0] }}</b><span>{{ $f[1] }}</span></div>
                        @endforeach
                    </div>
                @endif
                @if ($standing)
                    <p class="soft mt-3 mb-1">{{ $t($R['stand'], ['year' => $standing['year']]) }}</p>
                    <p class="play-facts mb-0" data-test="fact-line">{{ $factLine($standing, true) }}</p>
                @endif
            </div>
            <div class="grid gap-4 lg:grid-cols-2">
                <section class="card my-0">
                    <h2 class="mt-0">{{ $words['signals_title'] }}</h2>
                    <ol class="mb-0 list-decimal pl-6">
                        @foreach ($words['signals'] as $s)
                            <li>{{ $s }}</li>
                        @endforeach
                    </ol>
                </section>
                @if (! empty($words['brief']['team']))
                    <section class="card my-0">
                        <h2 class="mt-0">{{ $words['brief']['team_title'] }}</h2>
                        <p class="mb-0">{{ $words['brief']['team'] }}</p>
                    </section>
                @endif
            </div>
            @if (! empty($yearReading))
                {{-- RW-D63: one reading for the year, on an idea from the job. --}}
                <div class="card mt-4" data-test="year-reading">
                    <p class="mb-1 font-semibold">{{ $words['readings']['year_reading'] }}</p>
                    @include('ashby.readings-list', ['items' => [$yearReading], 'list' => 'year-brief'])
                </div>
            @endif
            <div class="play-foot">
                <span></span>
                <a wire:navigate href="{{ $stepUrl(1) }}" class="btn btn-main">{{ $C['go_to_table'] }}</a>
            </div>
        @elseif ($step === 1)
            {{-- 2. The table --}}
            <h1>{{ $C['table']['title'] }}</h1>
            {{-- Walk 11 Dec item 6e: the rules as three short lines. --}}
            <ul class="step-tiles pl-0" data-test="table-lead">
                @foreach ($C['table']['lead_lines'] as $line)
                    <li class="step-tile list-none">{{ $t($line, ['count' => count($people) > 3 ? $C['table']['five'] : $C['table']['three'], 'minutes' => $tableMinutes, 'checking' => $checkingMinutes]) }}</li>
                @endforeach
            </ul>
            <livewire:ashby.table :team-id="$teamId" :year="$year" :view-only="$viewOnly" :person="(string) request('person', '')" />
            <div class="play-foot">
                <a wire:navigate href="{{ $stepUrl(0) }}" class="btn">{{ $C['back'] }}</a>
                <a wire:navigate href="{{ $stepUrl(2) }}" class="btn btn-main">{{ $C['next_moment'] }}</a>
            </div>
        @elseif ($step === 2)
            {{-- 3. One moment --}}
            <form id="step-form" method="POST" action="{{ $action }}" x-data="{ picked: @js(! $sets || $choice !== '') }">
                @csrf
                <h1>{{ $M['title'] }}</h1>
                <p class="soft" data-test="moment-lead">{{ $t($C['moment_lead'], ['who' => preg_replace('/, to .*$/', '', (string) $M['who'])]) }} {{ ! empty($M['sets']) || $year === 2027 ? $C['moment_sets'] : $C['moment_saved'] }}</p>
                @php
                    $staffed = ! empty($M['says_staffed']) && $standing && (float) $standing['delivery_levels'][2] >= 210;
                    $offersAll = round((float) ($cards['offers'] ?? 230)) >= 230 && ! empty($M['context_all']);
                @endphp
                {{-- Walk 11 Dec item 7: the title is in the line above, so the quote carries the name only. --}}
                <div class="card">
                <div class="play-quote"><p><b>{{ preg_replace('/,.*$/', '', (string) $M['who']) }}:</b> "{{ $staffed ? $M['says_staffed'] : $M['says'] }}"</p></div>
                @if (! empty($M['context']) && $standing)
                    <p>{{ $t($offersAll ? $M['context_all'] : $M['context'], ['offers' => round((float) ($cards['offers'] ?? 230)), 'seniors' => round((float) $standing['delivery_levels'][1]), 'managers' => round((float) $standing['delivery_levels'][2])]) }}</p>
                @endif
                <fieldset @disabled($locked)>
                    @if ($year === 2027)
                        @php $offersNow = (int) round((float) old('offers', $cards['offers'] ?? 230)); @endphp
                        <div class="play-row" x-data="{ n: {{ $offersNow }} }" data-test="offers-slider">
                            <label for="offers" class="play-label"><b>{{ $M['number_label'] }}</b></label>
                            <input id="offers" name="offers" type="range" min="0" max="230" step="5" class="play-short" x-model.number="n" value="{{ $offersNow }}">
                            <output class="font-semibold" x-text="@js($C['offers_line']).replace('{n}', n).replace('{p}', Math.round(n / 230 * 100))">{{ $t($C['offers_line'], ['n' => $offersNow, 'p' => round($offersNow / 230 * 100)]) }}</output>
                        </div>
                        <p class="soft text-[14px]" data-test="offers-where">{{ $C['offers_where'] }}</p>
                        @error('offers') <p class="error">{{ $message }}</p> @enderror
                    @endif
                    @if (! empty($M['choices']))
                        <div class="play-row">
                            <div class="play-label"><b>{{ $M['choice_label'] }}</b>@if (! empty($M['choice_hint']))<br><small class="soft">{{ $M['choice_hint'] }}</small>@endif</div>
                            <div class="play-seg" data-test="moment-choices">
                                @foreach ($M['choices'] as $c)
                                    <label><input type="radio" name="{{ $sets }}" value="{{ $c[0] }}" @checked(old($sets, $choice) === $c[0]) x-on:change="picked = true"><span>{{ $c[1] }}</span></label>
                                @endforeach
                            </div>
                        </div>
                        @if (! empty($M['choice_effects']))
                            {{-- Walk 11 Dec item 18: what each choice does, from the model. --}}
                            <ul class="mb-3 grid gap-1 pl-0 text-[14px]" data-test="choice-effects">
                                @foreach ($M['choices'] as $c)
                                    @if (isset($M['choice_effects'][$c[0]]))<li class="list-none"><b>{{ $c[1] }}:</b> {{ $M['choice_effects'][$c[0]] }}</li>@endif
                                @endforeach
                            </ul>
                        @endif
                        @error($sets) <p class="error">{{ $message }}</p> @enderror
                    @endif
                    <label for="moment" class="mt-3 block"><b>{{ $M['text_label'] }}</b> <span class="soft text-[14px]">{{ $C['moment_length'] }}</span></label>
                    {{-- Item 43: what's typed is kept in this browser as you type, so a missed choice never costs the words. --}}
                    <textarea id="moment" name="text" placeholder="{{ $M['text_placeholder'] }}" data-test="moment-text"
                        x-data="{ key: 'moment-{{ $teamId }}-{{ $year }}' }"
                        x-init="try { if ($el.value.trim() === '' && localStorage.getItem(key)) { $el.value = localStorage.getItem(key); } } catch (e) {}"
                        x-on:input="try { localStorage.setItem(key, $el.value); } catch (e) {}">{{ old('text', $moment) }}</textarea>
                </fieldset>
                </div>
                <div class="play-foot">
                    @if ($locked)
                        <a wire:navigate href="{{ $stepUrl(1) }}" class="btn">{{ $C['back'] }}</a>
                        <a wire:navigate href="{{ $stepUrl(3) }}" class="btn btn-main">{{ $C['next_decide'] }}</a>
                    @else
                        <button name="to_step" value="1" class="btn">{{ $C['back'] }}</button>
                        @if (! empty($M['choices']))
                            <span class="soft ml-auto mr-2 text-[14px]" x-show="! picked" data-test="moment-missing">{{ $t($C['moment_missing'], ['question' => rtrim((string) $M['choice_label'], '?')]) }}</span>
                        @endif
                        <button name="to_step" value="3" class="btn btn-main" x-bind:disabled="! picked" data-test="moment-next">{{ $C['next_decide'] }}</button>
                    @endif
                </div>
            </form>
        @elseif ($step === 3)
            {{-- 4. Decide --}}
            @php $shown = []; @endphp
            @php
                $cardOf = ['workflows' => 'governance', 'oversight' => 'governance', 'checking' => 'governance', 'ai_check' => 'governance',
                    'tutor' => 'learning', 'mentoring' => 'learning', 'knowledge' => 'learning', 'transparency' => 'chro', 'share_gains' => 'chro',
                    'board_report' => 'chro', 'planning' => 'chro', 'forecast' => 'forecast'];
                $autosave = ! $locked && ! $viewOnly;
                // 17 Dec clean-up: the role on a small line above what the card decides, from the same words.
                $bandTitle = fn (string $title): string => str_contains($title, ': ')
                    ? '<span class="decide-role">'.e(\Illuminate\Support\Str::before($title, ': ')).'</span><span class="decide-what">'.e(\Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::after($title, ': '))).'</span>'
                    : e($title);
            @endphp
            <form id="step-form" method="POST" action="{{ $action }}"
                @if ($autosave)
                    x-data="{ saved: null, failed: null, done: {}, async save(e) {
                        const name = (e.target.name || '').replace(/\[.*$/, '');
                        const card = @js($cardOf)[name] || 'talent';
                        const row = e.target.closest('.play-row, td, .field');
                        try {
                            const r = await fetch($el.action, { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData($el) });
                            this.saved = r.ok ? card : null; this.failed = r.ok ? null : card;
                            if (r.ok) {
                                this.done[card] = true;
                                window.dispatchEvent(new CustomEvent('card-saved', { detail: { card } }));
                                if (row) {
                                    let mark = row.querySelector('.saved-here');
                                    if (! mark) { mark = document.createElement('span'); mark.className = 'saved-here'; mark.setAttribute('data-test', 'saved-here'); row.appendChild(mark); }
                                    mark.textContent = @js($K['saved']);
                                }
                            }
                        } catch (err) { this.failed = card; }
                    } }"
                    x-on:change="save($event)"
                @endif
            >
                @csrf
                <h1>{{ $t($K['title'], ['year' => $year]) }}</h1>
                <p>{{ $year === 2027 ? ($full ? $K['lead_first_one'] : $K['lead_first']) : ($full ? $K['lead_later_one'] : $K['lead_later']) }}</p>
                <fieldset @disabled($locked)>
                    @php $odds = old('forecast', $forecast); @endphp
                    <div class="card decide-card decide-odds mb-4" id="card-forecast" data-test="forecast" x-data="{ o: @js(array_map('intval', $odds)) }">
                        <h2 class="decide-band mt-0"><span class="decide-role">{{ $K['jump']['forecast'] }}</span><span class="decide-what">{{ $K['forecast']['title'] }}</span></h2>
                        @if ($year === 2027)
                            <p class="soft">{{ $K['forecast']['hint'] }}</p>
                        @else
                            {{-- Walk 11 Dec item 19: after the first year, one line with the full text behind More. --}}
                            <p class="soft mb-1" data-test="odds-later">{{ $K['forecast']['hint_later'] }}</p>
                            <details class="mb-3 text-[14px]"><summary class="soft cursor-pointer">{{ $K['forecast']['more'] }}</summary><p class="soft mt-1">{{ $K['forecast']['hint'] }}</p></details>
                        @endif
                        <div class="flex flex-wrap gap-4">
                            @foreach (array_values(array_keys($futureNames)) as $n => $f)
                                @php $name = $futureNames[$f]; @endphp
                                <label class="field"><span class="flex items-center gap-1.5"><i class="odds-{{ $n }} inline-block size-2.5 rounded-full" aria-hidden="true"></i>{{ $name }}</span>
                                    <input type="number" name="forecast[{{ $f }}]" min="0" max="100" step="1" class="w-24" value="{{ (int) $odds[$f] }}" x-model.number="o.{{ $f }}">
                                </label>
                            @endforeach
                        </div>
                        {{-- 17 Dec clean-up: the three odds as one bar, so the split shows at a glance. --}}
                        <div class="odds-bar mt-3" aria-hidden="true">
                            @foreach (array_keys($futureNames) as $n => $f)
                                <i class="odds-{{ $n }}" x-bind:style="'width:' + Math.max(0, Math.min(100, o.{{ $f }} || 0)) + '%'"></i>
                            @endforeach
                        </div>
                        <p class="mt-2 text-[13px]"><span class="soft" x-text="@js($K['forecast']['total']).replace('{total}', o.rapid + o.complement + o.constrained)"></span>
                            <span class="error font-bold" x-show="(o.rapid + o.complement + o.constrained) !== 100" x-cloak>{{ $K['forecast']['wrong'] }}</span></p>
                        @error('forecast') <p class="error">{{ $message }}</p> @enderror
                        @if ($autosave)<p class="text-[13px]"><span class="soft" x-show="done.forecast" x-cloak>{{ $K['saved'] }}</span><span class="error" x-show="failed === 'forecast'" x-cloak>{{ $K['not_saved_odds'] }}</span></p>@endif
                    </div>
                    <section class="decide-panel decide-governance" id="card-governance" data-test="panel-governance">
                    <h2 class="decide-band">{!! $bandTitle($K['governance']['title']) !!} @if ($autosave)<span class="soft text-[13px] font-normal" data-test="saved" x-show="done.governance" x-cloak>{{ $K['saved'] }}</span><span class="error text-[13px] font-normal" x-show="failed === 'governance'" x-cloak>{{ $K['not_saved'] }}</span>@endif</h2>
                    <p class="soft">{{ $K['governance']['hint'] }}</p>
                    @if ($guided)
                        <p data-test="guided-note">{{ $K['governance']['guided_note'] }}</p>
                    @endif
                    <p class="text-[14px]" data-test="work-key">{{ $K['governance']['key'] }}</p>
                    <div class="overflow-x-auto">
                        <table class="play-table">
                            <thead><tr>@foreach ($K['governance']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($K['governance']['workflows'] as $w)
                                    @if ($guided && ! in_array($w[0], \App\Ashby\Game\Cards::GUIDED, true))
                                        <input type="hidden" name="workflows[{{ $w[0] }}]" value="{{ $cards['workflows'][$w[0]] ?? 'people' }}">
                                        @continue
                                    @endif
                                    <tr>
                                        <td><b>{{ $w[1] }}</b><br><small class="soft">{{ $w[2] }}</small></td>
                                        <td>{{ $w[3] }}</td>
                                        <td>
                                            <select name="workflows[{{ $w[0] }}]" aria-label="{{ $w[1] }}">
                                                @foreach ($K['governance']['modes'] as $m)
                                                    <option value="{{ $m[0] }}" @selected(($cards['workflows'][$w[0]] ?? 'people') === $m[0])>{{ $m[1] }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @php $shown[] = 'workflows'; @endphp
                    @include('ashby.play-seg', ['name' => 'oversight', 'label' => $K['governance']['oversight_label'], 'hint' => $K['governance']['oversight_hint'], 'options' => $K['governance']['oversight']])
                    @php $shown[] = 'oversight'; @endphp
                    @if ($year >= 2029)
                        @include('ashby.play-seg', ['name' => 'checking', 'label' => $K['governance']['checking_label'], 'hint' => $K['governance']['checking_hint'], 'options' => $yesNo])
                        @php $shown[] = 'checking'; @endphp
                    @endif
                    @if ($year >= 2034)
                        @include('ashby.play-seg', ['name' => 'ai_check', 'label' => $K['governance']['ai_check_label'], 'hint' => $K['governance']['ai_check_hint'], 'options' => $yesNo])
                        @php $shown[] = 'ai_check'; @endphp
                    @endif

                    </section>
                    <section class="decide-panel decide-learning" id="card-learning" data-test="panel-learning">
                    <h2 class="decide-band">{!! $bandTitle($K['learning']['title']) !!} @if ($autosave)<span class="soft text-[13px] font-normal" data-test="saved" x-show="done.learning" x-cloak>{{ $K['saved'] }}</span><span class="error text-[13px] font-normal" x-show="failed === 'learning'" x-cloak>{{ $K['not_saved'] }}</span>@endif</h2>
                    @include('ashby.play-range', ['name' => 'tutor', 'label' => $K['learning']['tutor_label'], 'hint' => $K['learning']['tutor_hint'], 'step' => 10])
                    @if (! collect(\App\Ashby\Game\Record::CLIENT)->contains(fn ($w) => in_array((string) ($cards['workflows'][$w] ?? 'people'), ['draft_check', 'alone'], true)))
                        {{-- Walk 11 Dec item 20 --}}
                        <p class="soft -mt-2 text-[14px]" data-test="tutor-idle">{{ $K['learning']['tutor_idle'] }}</p>
                    @endif
                    @php $shown[] = 'tutor'; @endphp
                    @include('ashby.play-seg', ['name' => 'mentoring', 'label' => $K['learning']['mentoring_label'], 'hint' => null, 'options' => $K['learning']['mentoring']])
                    @php $shown[] = 'mentoring'; @endphp
                    @if ($year >= 2029)
                        @include('ashby.play-seg', ['name' => 'knowledge', 'label' => $K['learning']['knowledge_label'], 'hint' => $K['learning']['knowledge_hint'], 'options' => $K['learning']['knowledge']])
                        @php $shown[] = 'knowledge'; @endphp
                    @endif

                    </section>
                    <section class="decide-panel decide-talent" id="card-talent" data-test="panel-talent">
                    <h2 class="decide-band">{!! $bandTitle($K['talent']['title']) !!} @if ($autosave)<span class="soft text-[13px] font-normal" data-test="saved" x-show="done.talent" x-cloak>{{ $K['saved'] }}</span><span class="error text-[13px] font-normal" x-show="failed === 'talent'" x-cloak>{{ $K['not_saved'] }}</span>@endif</h2>
                    @if ($year === 2027)
                        <p>{{ $t($K['talent']['offers_line'], ['offers' => $cards['offers'] ?? 230]) }}</p>
                    @else
                        @include('ashby.play-range', ['name' => 'delivery_intake', 'label' => $K['talent']['delivery_label'], 'hint' => $K['talent']['delivery_hint'], 'step' => 5])
                        @php $shown[] = 'delivery_intake'; @endphp
                    @endif
                    @include('ashby.play-range', ['name' => 'ops_intake', 'label' => $K['talent']['ops_label'], 'hint' => $K['talent']['ops_hint'], 'step' => 5])
                    @php $shown[] = 'ops_intake'; @endphp
                    @include('ashby.play-seg', ['name' => 'lateral', 'label' => $K['talent']['lateral_label'], 'hint' => $K['talent']['lateral_hint'], 'options' => $K['talent']['lateral']])
                    @php
                        $entry = $standing ? [(float) $standing['delivery_levels'][0], (float) $standing['operations_levels'][0]] : [520.0, 364.0];
                        $layWith = fn (float $n): array => array_map(fn ($o) => [$o[0], $o[0] > 0 ? $t($K['talent']['lay_option'], ['pct' => $o[1], 'people' => (int) round($n * $o[0] / 100)]) : $o[1]], $K['talent']['lay']);
                    @endphp
                    @include('ashby.play-seg', ['name' => 'lay_delivery', 'label' => $K['talent']['lay_delivery_label'], 'hint' => $K['talent']['lay_hint'], 'options' => $layWith($entry[0])])
                    @include('ashby.play-seg', ['name' => 'lay_ops', 'label' => $K['talent']['lay_ops_label'], 'hint' => null, 'options' => $layWith($entry[1])])
                    @php array_push($shown, 'lateral', 'lay_delivery', 'lay_ops'); @endphp
                    @if ($year >= 2031)
                        @include('ashby.play-seg', ['name' => 'promotion', 'label' => $K['talent']['promotion_label'], 'hint' => $K['talent']['promotion_hint'], 'options' => $K['talent']['promotion']])
                        @php $shown[] = 'promotion'; @endphp
                    @endif
                    @if ($year >= 2033)
                        @include('ashby.play-seg', ['name' => 'retrain', 'label' => $K['talent']['retrain_label'], 'hint' => $K['talent']['retrain_hint'], 'options' => $K['talent']['retrain']])
                        @php $shown[] = 'retrain'; @endphp
                    @endif
                    </section>
                    <section class="decide-panel decide-chro" id="card-chro" data-test="panel-chro">
                    <h2 class="decide-band">{!! $bandTitle($K['chro']['title']) !!} @if ($autosave)<span class="soft text-[13px] font-normal" data-test="saved" x-show="done.chro" x-cloak>{{ $K['saved'] }}</span><span class="error text-[13px] font-normal" x-show="failed === 'chro'" x-cloak>{{ $K['not_saved'] }}</span>@endif</h2>
                    @include('ashby.play-seg', ['name' => 'transparency', 'label' => $K['chro']['transparency_label'], 'hint' => $K['chro']['transparency_hint'], 'options' => $yesNo])
                    @include('ashby.play-seg', ['name' => 'share_gains', 'label' => $K['chro']['gains_label'], 'hint' => $K['chro']['gains_hint'], 'options' => $yesNo])
                    @php array_push($shown, 'transparency', 'share_gains'); @endphp
                    @if ($year >= 2029)
                        <p>{{ $t($K['chro']['planning_line'], ['planning' => $K['chro']['planning_names'][$cards['planning'] ?? 'hr']]) }}</p>
                        @include('ashby.play-seg', ['name' => 'board_report', 'label' => $K['chro']['board_label'], 'hint' => $K['chro']['board_hint'], 'options' => $yesNo])
                        @php $shown[] = 'board_report'; @endphp
                    @endif

                    </section>
                    {{-- Cards the page doesn't show this year keep their saved values. --}}
                    @foreach ($cards as $key => $value)
                        @if (! in_array($key, $shown, true) && ! is_array($value))
                            <input type="hidden" name="{{ $key }}" value="{{ is_bool($value) ? (int) $value : $value }}">
                        @endif
                    @endforeach
                </fieldset>
                @error('confirm') <p class="error">{{ $message }}</p> @enderror
                @if ($errors->any() && ! $errors->has('confirm') && ! $errors->has('forecast'))
                    <p class="error">{{ $errors->first() }}</p>
                @endif
                <div class="play-foot">
                    @if ($locked)
                        <a wire:navigate href="{{ $stepUrl(2) }}" class="btn">{{ $C['back'] }}</a>
                    @else
                        <button name="to_step" value="2" class="btn">{{ $C['back'] }}</button>
                        <button formaction="{{ url("/play/{$year}/confirm") }}" class="btn btn-main">{{ $t($K['confirm'], ['year' => $year]) }}</button>
                    @endif
                </div>
            </form>
        @elseif ($step === 4 && $results)
            {{-- 5. Results --}}
            @php
                $ran = $results['years'];
                $last = end($ran);
                $p = (float) $last['profit'];
                // Walk 11 Dec item 11: the story, the dials and Why profit moved all start from the same place.
                $opening = $standing ?? array_merge(\App\Ashby\Game\Dials::START, isset($results['why']) ? ['profit' => (float) $results['why']['from']] : []);
                $story = $t($R['stories'][\App\Ashby\Game\Story::pick($last, $opening)], ['period' => $R['period'][count($ran) === 1 ? 'one' : 'two']]);
                $notes = [];
                foreach ($ran as $y) {
                    foreach ($y['notes'] as $n) {
                        preg_match('/(\d+)/', $n, $m);
                        $line = match (true) {
                            str_starts_with($n, 'Outage') => $R['outage'],
                            str_starts_with($n, 'Vendor') => $R['vendor'],
                            str_starts_with($n, 'Ruth') => $R['ruth'],
                            str_starts_with($n, 'Sofia') => $R['sofia'][substr($n, 6)] ?? null,
                            str_starts_with($n, 'Partner') => $R['partner'],
                            str_starts_with($n, 'Retrained nobody') => $R['retrain_none'],
                            str_starts_with($n, 'Retrained') => $R['retrain'],
                            default => null,
                        };
                        if ($line !== null) {
                            $notes[] = $t($line, ['year' => $y['year'], 'amount' => $m[1] ?? '']);
                        }
                    }
                }
                $start = ['delivery' => [520, 360, 210, 90], 'operations' => [364, 252, 147, 63]];
            @endphp
            <h1>{{ $t($R['title'], ['years' => collect($ran)->pluck('year')->join(' and ')]) }}</h1>
            @if (! $viewOnly && ! (trim((string) ($paragraph ?? '')) !== '' && (! $feedback['on'] || $feedback['text'])))
                <p class="notice" data-test="ahead-note"><a href="#looking-ahead">{{ $handover && $feedback['on'] ? $R['handover_note'] : ($feedback['on'] ? $R['ahead_note'] : $R['ahead_note_off']) }}</a></p>
            @endif
            <div class="play-two">
                <div>
                    <p class="soft">{{ $t($R['profit_in'], ['year' => $last['year']]) }}</p>
                    <div class="play-big"><span class="play-slab">{{ $money($p) }}</span></div>
                    @if (count($ran) > 1)
                        <p class="soft">{{ collect($ran)->map(fn ($y) => $y['year'].': '.$money((float) $y['profit']))->join(' · ') }}</p>
                    @endif
                </div>
                <div class="card play-panel">
                    <p data-test="story">{{ $story }}</p>
                    @if (count($ran) === 1 && $standing && (int) $standing['year'] === (int) $last['year'] - 1)
                        <p data-test="profit-change">{{ $t((float) $last['profit'] >= (float) $standing['profit'] ? $R['change_up'] : $R['change_down'], ['from' => $money((float) $standing['profit']), 'to' => $money((float) $last['profit'])]) }}</p>
                    @endif
                    @foreach ($notes as $n)
                        <p>{{ $n }}</p>
                    @endforeach
                </div>
            </div>
            <p class="play-facts" data-test="fact-line">{{ $factLine($last, false) }}</p>
            @if (! empty($results['evidence']))
                {{-- Walk 11 Dec item 11: fees that haven't moved read as held, not "100% of 2027's". --}}
                <p data-test="evidence">{{ $t((int) round((float) $results['evidence']['fees']) === 100 ? $R['evidence_held'] : $R['evidence'], $results['evidence']) }}</p>
            @endif
            @if (! empty($results['board']))
                <h2>{{ $R['board_title'] }}</h2>
                <p data-test="board-answer">{{ $R['board'][$results['board']] }}</p>
            @endif
            @if (! empty($results['why']))
                @php
                    $W = $R['why'];
                    $why = $results['why'];
                    $signed = fn (float $x): string => abs($x) < 50_000 ? $W['no_change'] : ($x < 0 ? '−$' : '+$').number_format(abs($x) / 1e6, 1).'M';
                    $change = $why['to'] - $why['from'];
                @endphp
                <section class="mt-4" data-test="why">
                    <h2>{{ $W['title'] }}</h2>
                    <p>{{ $t($change < 0 ? $W['line_down'] : $W['line_up'], ['from' => $money($why['from']), 'to' => $money($why['to']), 'before' => $why['before_year'] ?? $W['first_before'], 'year' => $last['year'], 'change' => abs($change) < 50000 ? $W['tiny'] : $money(abs($change))]) }}</p>
                    <p class="mb-1">{{ $W['money_title'] }}</p>
                    <table class="play-table mb-3">
                        <tbody>
                            @foreach ($W['money'] as $key => $label)
                                <tr><td>{{ $label }}</td><td class="n">{{ $signed((float) $why['money'][$key]) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="mb-1">{{ count($ran) > 1 ? $W['choices_title_term'] : $W['choices_title'] }}</p>
                    @if ($why['changes'] === [])
                        <p>{{ $W['none'] }}</p>
                    @else
                        <ul class="mb-2 list-disc pl-6">
                            @foreach ($why['changes'] as $c)
                                <li>{{ $c['label'] }}: {{ $signed((float) $c['effect']) }}@if (! empty($c['reason'])) <span class="soft" data-test="why-reason">({{ $c['reason'] }})</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($why['teaching']))
                        <p data-test="teaching-gave">{{ $t($W['teaching'], $why['teaching']) }}</p>
                    @endif
                    <p class="soft text-[14px]">{{ $t($W['total'], ['total' => $signed((float) $why['total']), 'rest' => $signed((float) $why['rest'])]) }}</p>
                </section>
            @endif
            <h2>{{ $t($R['levels_title'], ['year' => $last['year']]) }}</h2>
            <div class="overflow-x-auto">
                <table class="play-table">
                    {{-- Walk 11 Dec item 23: the year's change first, the start of 2027 lighter beside it. --}}
                    @php $yearStart = $standing && $year > 2027 ? $standing : null; @endphp
                    <thead><tr>
                        <th>{{ $R['levels_columns'][0] }}</th>
                        <th class="n">{{ $t($R['levels_columns'][1], ['year' => $last['year']]) }}</th>
                        @if ($yearStart)<th class="n" data-test="levels-year-start">{{ $t($R['levels_year_start'], ['year' => $year]) }}</th>@endif
                        <th class="n">{{ $t($R['levels_columns'][2], ['year' => $last['year']]) }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($R['families'] as $family => $familyName)
                            <tr><th colspan="{{ $yearStart ? 4 : 3 }}" class="text-left">{{ $familyName }}</th></tr>
                            @foreach ($R['levels'][$family] as $i => $l)
                                <tr>
                                    <td>{{ $l }}</td>
                                    <td class="n">{{ round((float) $last[$family.'_levels'][$i]) }}</td>
                                    @if ($yearStart)<td class="n">{{ round((float) $yearStart[$family.'_levels'][$i]) }}</td>@endif
                                    <td class="n soft">{{ $start[$family][$i] }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <h2>{{ $R['people_title'] }}</h2>
            @foreach (\App\Ashby\Game\Voices::pick((array) $cards, (array) $last, $savedSoFar ?? null) as $role => $key)
                <div class="play-quote" data-test="voice-{{ $role }}"><b>{{ $R['voices']['names'][$role] }}:</b> "{{ $R['voices'][$role][\App\Ashby\Game\Voices::later($R['voices'][$role], $key, (int) $year)] }}"</div>
            @endforeach

            @php $replyDone = ! $feedback['on'] || $feedback['text'] || $feedback['tried'] || ($feedback['dropped'] ?? false); @endphp
            {{-- Walk 11 Dec item 10: Looking ahead in its own highlighted panel, and the next year waits for it. --}}
            <form method="POST" action="{{ url("/play/{$year}/paragraph") }}" class="play-ahead" id="looking-ahead" data-test="looking-ahead" x-data="{ text: @js(old('paragraph', $paragraph ?? '')), sending: false }" x-on:submit="if (sending) { $event.preventDefault(); } sending = true">
                @csrf
                <h2 class="mt-0">{{ $handover ? $R['handover_title'] : $R['ahead_title'] }}</h2>
                <p>{{ $handover ? $R['handover_question'] : $t($R['ahead_question'], ['when' => $nextDecision ? $t($R['ahead_when_next'], ['year' => $nextDecision]) : $R['ahead_when_last']]) }}</p>
                @unless ($handover)
                    <p class="soft text-[14px]" data-test="ahead-parts">{{ $R['ahead_parts'] }}</p>
                @endunless
                <textarea name="paragraph" x-model="text" @class(['tall' => $handover]) placeholder="{{ $handover ? $R['handover_placeholder'] : $R['ahead_placeholder'] }}" @disabled($viewOnly)></textarea>
                @if ($handover)
                    <p class="play-note" x-bind:class="{ 'error': text.trim().split(/\s+/).filter(w => w !== '').length > 300 }"
                        x-text="@js($R['words_left']).replace('{count}', text.trim().split(/\s+/).filter(w => w !== '').length) + ' / 300'"></p>
                @endif
                @error('paragraph') <p class="error">{{ $message }}</p> @enderror
                @unless ($viewOnly)
                    <p class="play-note" data-test="paragraph-saves">{{ $C['feedback']['saves'] }}@if (trim((string) ($paragraph ?? '')) !== '') <b>{{ $C['feedback']['saved'] }}</b>@endif</p>
                @endunless
                @if ($feedback['on'] && ! $viewOnly)
                    <div class="card play-panel mt-3">
                        <h3 class="mb-1.5 font-bold">{{ $C['feedback']['title'] }}</h3>
                        @if ($feedback['text'])
                            <p>{{ $feedback['text'] }}</p>
                        @elseif ($feedback['tried'])
                            <p class="soft">{{ $C['feedback']['unavailable'] }}</p>
                        @else
                            <p class="soft">{{ ($feedback['dropped'] ?? false) ? $C['feedback']['dropped'] : ($handover ? $C['feedback']['note_handover'] : $C['feedback']['note']) }}</p>
                            {{-- A disabled button isn't sent with the form, so while sending it only looks disabled; the form refuses a second press. --}}
                            <button name="after" value="feedback" class="btn" x-bind:disabled="text.trim() === ''" x-bind:class="{ 'pointer-events-none opacity-60': sending }" data-test="ask-daniel">{{ $C['feedback']['button'] }}</button>
                        @endif
                        <p class="mt-2" x-show="sending" x-cloak data-test="feedback-wait"><x-wait-dots /></p>
                        @error('feedback') <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endif
                @if (! empty($instructorNote))
                    <div class="card play-panel mt-3" data-test="instructor-note">
                        <h3 class="mb-1.5 font-bold">{{ $R['instructor_note'] }}</h3>
                        <p class="mb-0">{{ $instructorNote }}</p>
                    </div>
                @endif
                <div class="play-foot">
                    @if ($viewOnly)
                        <a wire:navigate href="{{ $stepUrl(3) }}" class="btn">{{ $C['back'] }}</a>
                    @else
                        <button name="to_step" value="3" class="btn">{{ $C['back'] }}</button>
                        @if ($replyDone)
                            <button name="after" value="next" class="btn btn-main" x-bind:disabled="text.trim() === ''" data-test="next-year">
                                <span x-show="text.trim() !== ''">{{ $nextDecision ? $t($nextOpen ? $R['next_year'] : $R['next_year_closed'], ['year' => $nextDecision]) : $R['to_replay'] }}</span>
                                <span x-show="text.trim() === ''" x-cloak>{{ $R['ahead_wait_off'] }}</span>
                            </button>
                        @else
                            <button type="button" class="btn btn-main" disabled data-test="next-year-wait">{{ $R['ahead_wait'] }}</button>
                        @endif
                    @endif
                </div>
            </form>
        @endif
    </div>

    @if (! $viewOnly && ! empty($tour))
        @include('ashby.tour', ['name' => 'participant', 'steps' => $tour, 'words' => $tourWords])
    @endif
</x-site>
