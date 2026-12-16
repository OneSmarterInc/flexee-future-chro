@php
    $R = $words['faculty']['roster'];
    $P = $words['faculty']['passwords'];
    $seatNames = $words['common']['seats'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'].'/roster';
    $byId = collect($people)->keyBy('id');
    $box = 'rounded-lg border border-[#c9ced4] p-2';
    $count = fn (int $n): string => $n === 1 ? $R['people_one'] : $t($R['people_many'], ['count' => $n]);
    $unplacedPeople = collect($people)->filter(fn (array $p): bool => $p['team'] === null)->values()->all();
@endphp
<x-site :title="$R['title']" :sub="$R['title'].' · '.$section['name']">
    <x-staff :section-id="$section['id']" here="roster">
    @include('ashby.faculty._next-step', ['F' => $words['faculty']])
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="mb-2 text-2xl font-bold tracking-tight">{{ $R['title'] }}</h1>
            <p class="soft mb-2">{{ $R['lead'] }}</p>
        </div>
        @include('ashby.faculty._guide', ['key' => 'roster'])
    </div>
    @php
        $RSum = $R['summary'];
        $icon = fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
        $I = [
            'people' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
            'placed' => 'M20 6 9 17l-5-5',
            'teams' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
            'join' => 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7',
            'mail' => 'M4 4h16v16H4zM4 6l8 7 8-7',
            'add' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM19 8v6M22 11h-6',
            'staff' => 'M12 2 2 7l10 5 10-5zM2 17l10 5 10-5M2 12l10 5 10-5',
        ];
        $summary = [
            ['people', $RSum['people'], (string) $counts['participants'], $counts['participants'] > 0],
            ['placed', $RSum['placed'], $t($RSum['placed_value'], ['placed' => $counts['placed'], 'total' => $counts['participants']]), $counts['participants'] > 0 && $counts['placed'] === $counts['participants']],
            ['teams', $RSum['teams'], (string) $counts['teams'], $counts['teams'] > 0],
            ['join', $RSum['join'], $joinLink ? $RSum['join_on'] : $RSum['join_off'], (bool) $joinLink || $counts['participants'] > 0],
            ['mail', $RSum['mail'], $mail ? $RSum['mail_on'] : $RSum['mail_off'], true],
        ];
    @endphp
    <p class="sr-only">{{ $t($R['counts'], ['participants' => $counts['participants'], 'placed' => $counts['placed'], 'teams' => $counts['teams'] === 1 ? $R['teams_one'] : $t($R['teams_many'], ['count' => $counts['teams']])]) }}</p>
    <div class="mb-4 grid gap-2 sm:grid-cols-3 xl:grid-cols-5" data-test="roster-summary">
        @foreach ($summary as [$k, $label, $value, $ok])
            <div class="sum-tile hover:border-[#e3e7ea]">
                <span @class(['sum-icon', 'is-ok' => $ok])>{!! $icon($I[$k]) !!}</span>
                <span class="min-w-0">
                    <span class="block text-[12px] font-semibold tracking-wide text-[#5b6770] uppercase">{{ $label }}</span>
                    <span class="block truncate text-[14px] font-semibold">{{ $value }}</span>
                </span>
            </div>
        @endforeach
    </div>
    @foreach ($errors->all() as $e)
        <p class="error" role="alert">{{ $e }}</p>
    @endforeach
    @if ($notice)
        <p class="error">{{ $notice }}</p>
    @endif
    <p class="sec-note">{{ $mail ? $R['mail_on'] : $R['mail_off'] }}</p>
    @include('ashby.passwords', ['passwords' => $passwords])

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <section class="card sec my-0">
            <header class="sec-head">
                <span class="sec-icon">{!! $icon($I['join']) !!}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-bold">{{ $R['join']['title'] }}<x-tip k="roster_join" /></h2>
                    <p class="soft text-[13px]">{{ $R['join']['lead'] }}</p>
                </div>
                <span @class(['pill', 'pill-done' => (bool) $joinLink])>{{ $joinLink ? $RSum['join_on'] : $RSum['join_off'] }}</span>
            </header>
            @if ($joinLink)
                <p class="sec-band mb-3 flex items-center gap-2"><code class="min-w-0 flex-1 truncate font-mono text-[13px]">{{ $joinLink }}</code> @include('ashby.copy', ['text' => $joinLink, 'P' => $P])</p>
            @else
                <p class="soft mb-3">{{ $R['join']['none'] }}</p>
            @endif
            <div class="flex flex-wrap items-end justify-between gap-3">
                <form method="POST" action="{{ $base }}/join-code">
                    @csrf
                    <button @class(['btn', 'btn-main' => ! $joinLink])>{{ $joinLink ? $R['join']['replace'] : $R['join']['make'] }}</button>
                </form>
                <form method="POST" action="{{ $base }}/capacity" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="field mb-0">{{ $R['join']['limit'] }}
                        <input type="number" name="capacity" min="1" value="{{ $section['capacity'] }}" placeholder="{{ $R['join']['no_limit'] }}" class="max-w-[120px]">
                    </label>
                    <button class="btn">{{ $R['join']['save_limit'] }}</button>
                </form>
            </div>
        </section>
        <section class="card sec my-0">
            <header class="sec-head">
                <span class="sec-icon">{!! $icon($I['add']) !!}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-bold">{{ $R['add']['title'] }}<x-tip k="roster_add" /></h2>
                    <p class="soft text-[13px]">{{ $R['add']['hint'] }}</p>
                </div>
            </header>
            <form method="POST" action="{{ $base }}/add">
                @csrf
                <textarea name="list" rows="3" aria-label="{{ $R['add']['title'] }}" class="{{ $box }} w-full" placeholder="name@example.com" required>{{ old('list') }}</textarea>
                <div class="mt-2 flex flex-wrap items-end justify-between gap-2">
                    <label class="field mb-0">{{ $R['add']['to_team'] }}
                        <select name="team_id">
                            <option value="">{{ $R['add']['no_team'] }}</option>
                            @foreach ($teams as $tm)
                                <option value="{{ $tm['id'] }}">{{ $tm['name'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn btn-main">{{ $R['add']['button'] }}</button>
                </div>
            </form>
        </section>
    </div>

    <section class="card sec mt-4">
        <header class="sec-head mb-0 flex-wrap border-b-0 pb-0">
            <span class="sec-icon">{!! $icon($I['teams']) !!}</span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold">{{ $R['teams']['title'] }}<x-tip k="roster_teams" /></h2>
                <p class="soft text-[13px]">{{ $t($R['counts'], ['participants' => $counts['participants'], 'placed' => $counts['placed'], 'teams' => $counts['teams'] === 1 ? $R['teams_one'] : $t($R['teams_many'], ['count' => $counts['teams']])]) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ $base }}/teams/form">@csrf<button class="btn btn-main">{{ $R['teams']['form'] }}</button></form>
                <form method="POST" action="{{ $base }}/teams">@csrf<button class="btn">{{ $R['teams']['new'] }}</button></form>
            </div>
        </header>
    </section>

    <div class="mt-3 grid items-start gap-4 xl:grid-cols-2">
        @foreach ($teams as $tm)
            @php($hasChro = collect($tm['members'])->contains(fn ($id) => in_array('chro', $byId[$id]['seats'] ?? [], true)))
            <section class="team-card" data-test="team-card">
                <div class="team-head">
                    <form method="POST" action="{{ $base }}/teams/{{ $tm['id'] }}" class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                        @csrf
                        <input name="name" value="{{ $tm['name'] }}" aria-label="{{ $R['teams']['rename'] }}" class="team-name" required>
                        <button class="btn min-h-8 px-2.5 py-1 text-[13px]">{{ $R['teams']['rename'] }}</button>
                        @if ($tm['can_delete'])
                            <button class="btn btn-danger min-h-8 px-2.5 py-1 text-[13px]" formaction="{{ $base }}/teams/{{ $tm['id'] }}/delete">{{ $R['teams']['delete'] }}</button>
                        @endif
                        <span class="pill">{{ $count(count($tm['members'])) }}</span>
                        @if (count($tm['members']) > 0 && ! $hasChro)<span class="pill bg-[#fdf3e1] text-[#8a5a12]">{{ $RSum['no_chro'] }}</span>@endif
                    </form>
                    @if ($tm['see'])
                        <a href="{{ $tm['see'] }}" class="btn btn-main min-h-8 px-2.5 py-1 text-[13px]">{{ $R['teams']['see'] }}</a>
                    @endif
                </div>
                @if ($tm['size_note'])
                    <p class="sec-warn mx-3 mt-2 rounded-md border px-3 py-1.5 text-[13px]">{{ count($tm['members']) === 1 ? $R['teams']['size_note_one'] : $t($R['teams']['size_note'], ['count' => count($tm['members'])]) }}</p>
                @endif
                @if (count($tm['members']) === 0)
                    <p class="soft px-3 py-3 text-[13px]">{{ $R['teams']['empty'] }}</p>
                @endif
                <div class="divide-y divide-[#eceff1]">
                    @foreach ($tm['members'] as $id)
                        @include('ashby.faculty.roster-person', ['p' => $byId[$id], 'tm' => $tm])
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if (count($unplacedPeople) > 0)
        <section class="team-card mt-4 border-[#f0d9a8]">
            <div class="team-head bg-[#fdf8ec]">
                <h2 class="text-base font-bold">{{ $R['people']['unplaced'] }}</h2>
                <span class="pill">{{ $count(count($unplacedPeople)) }}</span>
            </div>
            <div class="divide-y divide-[#eceff1]">
                @foreach ($unplacedPeople as $p)
                    @include('ashby.faculty.roster-person', ['p' => $p, 'tm' => null])
                @endforeach
            </div>
        </section>
    @endif

    <section class="card sec mt-4">
        <header class="sec-head">
            <span class="sec-icon">{!! $icon($I['staff']) !!}</span>
            <div class="min-w-0 flex-1"><h2 class="text-lg font-bold">{{ $R['instructors'] }}<x-tip k="roster_instructors" /></h2></div>
        </header>
        <ul class="flex flex-wrap gap-2 text-[13.5px]">
            @foreach ($instructors as $i)
                <li class="flex items-center gap-2 rounded-lg border border-[#e3e7ea] px-3 py-1.5">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($i['name'], 0, 1)) }}</span>
                    <span><b>{{ $i['name'] }}</b> <span class="soft">{{ $i['email'] }}</span>@if ($i['lead']) <span class="pill pill-done">{{ $R['lead_label'] }}</span>@endif</span>
                </li>
            @endforeach
        </ul>
    </section>
    </x-staff>
</x-site>
