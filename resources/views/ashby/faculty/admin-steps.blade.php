@php
    // Making a class in four steps, as in the Marketing Strategy portal: details, calendar, instructors, ready.
    $F = $words['faculty'];
    $A = $F['admin'];
    $S = $F['portal']['steps'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $order = ['details', 'calendar', 'instructors', 'ready'];
    $at = array_search($step, $order, true);
    $id = $section['id'] ?? null;
    $href = fn (string $key): ?string => $id === null ? null : ($key === 'details' ? null : '/admin/classes/'.$id.'/'.$key);
    $title = $step === 'ready' ? $S['ready_title'] : ($section['name'] ?? $A['class']['title']);
@endphp
<x-site :title="$A['class']['title']" :crumb="$A['class']['title'].' · '.$S['labels'][$at]">
    <x-staff :section-id="null" here="admin">
        {{-- The steps bar: where the administrator is, and the steps already done as links. --}}
        <ol class="mb-6 flex flex-wrap items-center gap-x-2 gap-y-2 text-[13.5px] font-semibold" data-test="admin-steps" aria-label="{{ $t($S['of'], ['n' => $at + 1]) }}">
            @foreach ($order as $i => $key)
                <li class="flex items-center gap-2">
                    @php($state = $i < $at ? 'done' : ($i === $at ? 'now' : 'later'))
                    @php($link = $state === 'done' ? $href($key) : null)
                    @if ($link !== null)<a href="{{ $link }}" class="no-underline">@endif
                    <span @class([
                        'flex items-center gap-2 rounded-full px-3 py-1.5',
                        'bg-brand text-white' => $state === 'now',
                        'bg-emerald-100 text-emerald-900' => $state === 'done',
                        'bg-white text-slate-500 shadow-[0_0_0_1px_rgb(226_232_240)]' => $state === 'later',
                    ]) @if ($state === 'now') aria-current="step" @endif data-test="step-{{ $key }}">
                        <span @class(['flex size-5 items-center justify-center rounded-full text-[11px]', 'bg-accent text-brand' => $state === 'now', 'bg-emerald-700 text-white' => $state === 'done', 'bg-slate-200 text-slate-600' => $state === 'later'])>{{ $state === 'done' ? '✓' : $i + 1 }}</span>
                        {{ $S['labels'][$i] }}
                    </span>
                    @if ($link !== null)</a>@endif
                    @if (! $loop->last)<span aria-hidden="true" class="text-slate-400">→</span>@endif
                </li>
            @endforeach
        </ol>

        <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $t($S['of'], ['n' => $at + 1]) }}</p>
        <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $title }}</h1>
        @foreach ($errors->all() as $e)
            <p class="error" role="alert">{{ $e }}</p>
        @endforeach

        @if ($step === 'details')
            <p class="soft mb-4">{{ $S['new_lead'] }}</p>
            <section class="card" id="make">
                <form method="POST" action="/admin/classes" class="fields">
                    @csrf
                    <input type="hidden" name="steps" value="1">
                    <label>{{ $A['class']['name'] }} <input name="name" required value="{{ old('name') }}"></label>
                    <label>{{ $A['class']['length'] }}
                        <select name="length">
                            <option value="full">{{ $F['length']['short_full'] }}</option>
                            <option value="slice">{{ $F['length']['short_slice'] }}</option>
                        </select></label>
                    <label>{{ $A['class']['format'] }}
                        <select name="format">
                            <option value="term">{{ $F['calendar']['format']['term'] }}</option>
                            <option value="workshop">{{ $F['calendar']['format']['workshop'] }}</option>
                        </select></label>
                    {{-- The administrator leads the class until step 3 names someone else. --}}
                    <input type="hidden" name="instructor_id" value="{{ $me }}">
                    <label>{{ $A['class']['timezone'] }}
                        <select name="timezone">
                            @foreach ($timezones as $z => $label)
                                <option value="{{ $z }}" @selected($z === 'America/New_York')>{{ $label }}</option>
                            @endforeach
                        </select></label>
                    <label>{{ $A['class']['capacity'] }} <input type="number" name="capacity" min="1"></label>
                    <button class="btn btn-main" data-test="steps-next">{{ $S['next'] }}</button>
                </form>
            </section>
        @elseif ($step === 'calendar')
            <p class="soft mb-4">{{ $S['calendar_lead'] }}</p>
            <section class="card">
                <h2 class="mb-1 text-xl font-bold">{{ $F['calendar']['title'] }} · {{ $F['calendar']['format'][$section['format']] }}</h2>
                <p class="soft mb-3 text-[13px]">{{ $t($F['calendar']['lead'], ['timezone' => $section['timezone']]) }}</p>
                <form method="POST" action="/faculty/{{ $id }}/calendar/fill" class="mb-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="field">{{ $F['calendar']['first'] }}
                        <input type="datetime-local" name="first" value="{{ $calendar[$section['years'][0]]['opens_at'] ?? '' }}" required>
                    </label>
                    <button class="btn">{{ $F['calendar']['fill'] }}</button>
                </form>
                <form method="POST" action="/faculty/{{ $id }}/calendar">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="play-table">
                            <thead><tr>@foreach ($F['calendar']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($section['years'] as $y)
                                    <tr>
                                        <td>{{ $y }}</td>
                                        <td><input type="datetime-local" class="rounded-lg border border-[#c9ced4] p-2" name="years[{{ $y }}][opens_at]" value="{{ $calendar[$y]['opens_at'] ?? '' }}" aria-label="{{ $F['calendar']['opens'] }} {{ $y }}"></td>
                                        <td><input type="datetime-local" class="rounded-lg border border-[#c9ced4] p-2" name="years[{{ $y }}][closes_at]" value="{{ $calendar[$y]['closes_at'] ?? '' }}" aria-label="{{ $F['calendar']['closes'] }} {{ $y }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <input type="hidden" name="auto_run" value="0">
                    <label class="my-2 flex items-center gap-2 text-[13px]"><input type="checkbox" name="auto_run" value="1" @checked($section['auto_run'])> {{ $F['calendar']['auto_run'] }}</label>
                    <p class="soft mb-2 text-[13px]">{{ $F['calendar']['auto_note'] }}</p>
                    <button class="btn">{{ $F['calendar']['save'] }}</button>
                </form>
            </section>
            <div class="mt-4 flex justify-end"><a href="{{ $href('instructors') }}" class="btn btn-main" data-test="steps-next">{{ $S['next'] }}</a></div>
        @elseif ($step === 'instructors')
            <p class="soft mb-4">{{ $S['instructor_lead'] }}</p>
            <section class="card grid gap-4">
                <form method="POST" action="/admin/classes/{{ $id }}/lead" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="field">{{ $S['lead'] }}
                        <select name="instructor_id">
                            @foreach ($instructors as $i)
                                <option value="{{ $i['id'] }}" @selected(($section['lead']['id'] ?? null) === $i['id'])>{{ $i['id'] === $me ? $t($A['class']['you'], ['name' => $i['name']]) : $i['name'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn">{{ $A['classes']['make_lead'] }}</button>
                    <button class="btn" formaction="/admin/classes/{{ $id }}/co">{{ $A['classes']['add_co'] }}</button>
                </form>
                <div>
                    <p class="text-[13px] font-semibold text-[#3b434c]">{{ $S['co'] }}</p>
                    @forelse ($section['co'] as $co)
                        <form method="POST" action="/admin/classes/{{ $id }}/co/{{ $co['id'] }}/remove" class="mt-1 flex items-center gap-2">
                            @csrf
                            {{ $co['name'] }} <button class="btn min-h-7 px-1.5 py-0.5 text-xs">{{ $A['classes']['remove'] }}</button>
                        </form>
                    @empty
                        <p class="soft text-sm">{{ $S['co_none'] }}</p>
                    @endforelse
                </div>
            </section>
            <div class="mt-4 flex justify-between"><a href="{{ $href('calendar') }}" class="btn">{{ $S['back'] }}</a><a href="{{ $href('ready') }}" class="btn btn-main" data-test="steps-next">{{ $S['next'] }}</a></div>
        @else
            <p class="soft mb-4">{{ $S['ready_lead'] }}</p>
            @php($st = $section['strip'])
            <section class="card" data-test="steps-ready">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div><dt class="soft text-[12px] font-semibold uppercase">{{ $A['class']['name'] }}</dt><dd class="font-semibold text-brand">{{ $section['name'] }}</dd><dd class="soft text-[13px]">{{ $st['format'] }}</dd></div>
                    <div><dt class="soft text-[12px] font-semibold uppercase">{{ $A['class']['timezone'] }}</dt><dd class="font-semibold text-brand">{{ $st['zone'] }} · {{ $st['zoneName'] }}</dd></div>
                    <div><dt class="soft text-[12px] font-semibold uppercase">{{ $S['calendar_set'] }}</dt><dd class="font-semibold text-brand">{{ $section['timed'] === 0 ? $S['calendar_none'] : $t($S['calendar_some'], ['count' => $section['timed'], 'total' => count($section['years'])]) }}</dd></div>
                    <div><dt class="soft text-[12px] font-semibold uppercase">{{ $S['lead'] }}</dt><dd class="font-semibold text-brand">{{ $section['lead']['name'] ?? '' }}</dd>
                        <dd class="soft text-[13px]">{{ $S['co'] }}: {{ $section['co'] === [] ? $S['co_none'] : collect($section['co'])->pluck('name')->implode(', ') }}</dd></div>
                </dl>
            </section>
            <div class="mt-4 flex justify-between"><a href="{{ $href('instructors') }}" class="btn">{{ $S['back'] }}</a><a href="/faculty/{{ $id }}" class="btn btn-main" data-test="steps-open">{{ $S['open'] }}</a></div>
        @endif
    </x-staff>
</x-site>
