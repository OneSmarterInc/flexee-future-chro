@php
    $F = $words['faculty'];
    $A = $F['admin'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
@php($AT = $showArchived ? $A['archived_page']['title'] : $A['title'])
<x-site :title="$AT" :sub="$words['common']['company']">
    <x-staff :section-id="null" :here="$showArchived ? 'archived' : 'admin'">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1 text-3xl font-extrabold">{{ $AT }}</h1>
            <p class="soft">{{ $showArchived ? $A['archived_page']['lead'] : $A['lead'] }}</p>
        </div>
        @unless ($showArchived)<a href="#make" class="btn btn-main">{{ $A['make_button'] }}</a>@endunless
    </div>
    @foreach ($errors->all() as $e)
        <p class="error" role="alert">{{ $e }}</p>
    @endforeach

    @if (count($due) > 0)
        <dialog id="due-pop" class="pop" data-test="due-pop" x-data x-init="$el.showModal()">
            <form method="POST" action="/admin/classes/due" class="grid gap-3">
                @csrf
                <h2 class="text-lg font-bold">{{ $A['classes']['due_pop']['title'] }}</h2>
                <p>{{ $t($A['classes']['due_pop']['body'], ['date' => $keepUntil]) }}</p>
                <ul class="grid gap-1">
                    @foreach ($due as $d)
                        <li><label class="flex items-center gap-2"><input type="checkbox" name="ids[]" value="{{ $d['id'] }}" checked> {{ $d['name'] }} <span class="soft text-[13px]">({{ $t($A['classes']['due_pop']['archived'], ['date' => $d['archived']]) }})</span></label></li>
                    @endforeach
                </ul>
                <p class="soft text-[13px]">{{ $A['classes']['due_pop']['warning'] }}</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" class="btn" onclick="this.closest('dialog').close()">{{ $A['classes']['due_pop']['later'] }}</button>
                    <button class="btn" name="action" value="keep">{{ $A['classes']['due_pop']['keep'] }}</button>
                    <button class="btn btn-danger" name="action" value="delete">{{ $A['classes']['due_pop']['delete'] }}</button>
                </div>
            </form>
        </dialog>
    @endif

    @if (count($classes) === 0)
        <p class="soft">{{ $showArchived ? $A['archived_page']['none'] : $A['classes']['none'] }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="play-table">
                <thead><tr>@foreach ($A['classes']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($classes as $c)
                        <tr>
                            <td>
                                <div class="font-semibold">{{ $c['name'] }}@if ($c['archived']) <span class="pill">{{ $A['classes']['archived'] }}</span>@endif</div>
                                <div class="soft text-[13px]">{{ $F['calendar']['format'][$c['format']] }} · {{ $F['length']['short_'.$c['length']] }}</div>
                                @if ($c['delete_on'] !== null)<div class="soft text-[13px]">{{ $t($A['classes']['delete_on'], ['date' => $c['delete_on']]) }}</div>@endif
                            </td>
                            <td>{{ $c['lead']['name'] ?? '' }}</td>
                            <td class="text-[13px]">
                                @foreach ($c['co'] as $co)
                                    <form method="POST" action="/admin/classes/{{ $c['id'] }}/co/{{ $co['id'] }}/remove" class="mb-1 flex items-center gap-1">
                                        @csrf
                                        {{ $co['name'] }} <button class="btn min-h-7 px-1.5 py-0.5 text-xs">{{ $A['classes']['remove'] }}</button>
                                    </form>
                                @endforeach
                            </td>
                            <td>{{ $c['people'] }}</td>
                            <td>{{ $c['open_through'] < 2027 ? $A['classes']['not_started'] : $t($A['classes']['started'], ['year' => $c['open_through']]) }}</td>
                            <td>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="/faculty/{{ $c['id'] }}" class="btn btn-main">{{ $A['classes']['open'] }}</a>
                                    <form method="POST" action="/admin/classes/{{ $c['id'] }}/lead" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <select name="instructor_id" aria-label="{{ $A['class']['instructor'] }}" class="rounded-lg border border-[#c9ced4] p-2">
                                            @foreach ($instructors as $i)
                                                <option value="{{ $i['id'] }}" @selected(($c['lead']['id'] ?? null) === $i['id'])>{{ $i['name'] }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn">{{ $A['classes']['make_lead'] }}</button>
                                        <button class="btn" formaction="/admin/classes/{{ $c['id'] }}/co">{{ $A['classes']['add_co'] }}</button>
                                    </form>
                                    @if ($c['can_delete'])
                                        <form method="POST" action="/admin/classes/{{ $c['id'] }}/delete">@csrf<button class="btn btn-danger" title="{{ $A['classes']['delete_note'] }}">{{ $A['classes']['delete'] }}</button></form>
                                    @else
                                        @if ($c['archived'])
                                            <form method="POST" action="/admin/classes/{{ $c['id'] }}/archive">
                                                @csrf
                                                <input type="hidden" name="restore" value="1">
                                                <button class="btn">{{ $A['classes']['unarchive'] }}</button>
                                            </form>
                                            <button type="button" class="btn btn-danger" onclick="document.getElementById('purge-{{ $c['id'] }}').showModal()">{{ $A['classes']['purge'] }}</button>
                                            <dialog id="purge-{{ $c['id'] }}" class="pop text-left" data-test="purge-pop">
                                                <form method="POST" action="/admin/classes/{{ $c['id'] }}/purge" class="grid gap-3">
                                                    @csrf
                                                    <h2 class="text-lg font-bold">{{ $t($A['classes']['purge_pop']['title'], ['name' => $c['name']]) }}</h2>
                                                    <p>{{ $A['classes']['purge_pop']['body'] }}</p>
                                                    <p>{{ $A['classes']['purge_pop']['save_first'] }}
                                                        <a class="underline" href="/faculty/{{ $c['id'] }}/export/results.csv">{{ $A['classes']['purge_pop']['results'] }}</a> ·
                                                        <a class="underline" href="/faculty/{{ $c['id'] }}/export/gradebook.csv">{{ $A['classes']['purge_pop']['gradebook'] }}</a></p>
                                                    <label class="grid gap-1">{{ $A['classes']['purge_pop']['type'] }}
                                                        <input name="name" autocomplete="off" required class="rounded-lg border border-[#c9ced4] p-2"></label>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="button" class="btn" onclick="this.closest('dialog').close()">{{ $A['classes']['purge_pop']['no'] }}</button>
                                                        <button class="btn btn-danger">{{ $A['classes']['purge_pop']['yes'] }}</button>
                                                    </div>
                                                </form>
                                            </dialog>
                                        @else
                                            <button type="button" class="btn" onclick="document.getElementById('archive-{{ $c['id'] }}').showModal()">{{ $A['classes']['archive'] }}</button>
                                            <dialog id="archive-{{ $c['id'] }}" class="pop text-left" data-test="archive-pop">
                                                <form method="POST" action="/admin/classes/{{ $c['id'] }}/archive" class="grid gap-3">
                                                    @csrf
                                                    <h2 class="text-lg font-bold">{{ $t($A['classes']['archive_pop']['title'], ['name' => $c['name']]) }}</h2>
                                                    <p>{{ $t($A['classes']['archive_pop']['body'], ['date' => $keepUntil]) }}</p>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="button" class="btn" onclick="this.closest('dialog').close()">{{ $A['classes']['archive_pop']['no'] }}</button>
                                                        <button class="btn btn-main">{{ $A['classes']['archive_pop']['yes'] }}</button>
                                                    </div>
                                                </form>
                                            </dialog>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="soft mt-2 text-[13px]">{{ $A['classes']['rule'] }}
        @if ($showArchived)
            <a href="/admin" class="underline">{{ $A['classes']['hide_archived'] }}</a>
        @elseif ($archivedCount > 0)
            <a href="/admin/archived" class="underline">{{ $t($A['classes']['show_archived'], ['count' => $archivedCount]) }}</a>
        @endif
    </p>

    @unless ($showArchived)
    <section id="make" class="card mt-6">
        <h2 class="mb-3 text-xl font-bold">{{ $A['make_button'] }}</h2>
        <form method="POST" action="/admin/classes" class="fields">
            @csrf
            <label>{{ $A['class']['name'] }} <input name="name" required></label>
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
            <label>{{ $A['class']['instructor'] }}
                <select name="instructor_id">
                    @foreach ($instructors as $i)
                        <option value="{{ $i['id'] }}" @selected($i['id'] === $me)>{{ $i['id'] === $me ? $t($A['class']['you'], ['name' => $i['name']]) : $i['name'] }}</option>
                    @endforeach
                </select></label>
            <label>{{ $A['class']['timezone'] }}
                <select name="timezone">
                    @foreach ($timezones as $z => $label)
                        <option value="{{ $z }}" @selected($z === 'America/New_York')>{{ $label }}</option>
                    @endforeach
                </select></label>
            <label>{{ $A['class']['capacity'] }} <input type="number" name="capacity" min="1"></label>
            <button class="btn btn-main">{{ $A['class']['button'] }}</button>
        </form>
        <p class="soft mt-2 text-[13px]">{{ $A['class']['next'] }}</p>
    </section>

    <section class="mt-6">
        <h2 class="mb-1 text-xl font-bold">{{ $F['sample_button'] }}</h2>
        <p class="soft mb-3">{{ $F['sample_note'] }}</p>
        <form method="POST" action="/faculty/sample" class="flex flex-wrap items-end gap-2">
            @csrf
            <label class="field">{{ $F['future']['title'] }}
                <select name="future">
                    @foreach ($futures as $f)
                        <option value="{{ $f }}">{{ $F['future']['names'][$f] }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-main">{{ $F['sample_button'] }}</button>
        </form>
    </section>
    @endunless

    @if (! empty($tour))
        @include('ashby.tour', ['name' => 'admin', 'steps' => $tour, 'words' => $tourWords])
    @endif
    </x-staff>
</x-site>
