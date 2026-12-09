@php
    $A = $words['faculty']['admin'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
<x-site :title="$A['title']" :sub="$A['title']">
    <x-staff :section-id="null" here="admin">
    <h1 class="mb-2 text-3xl font-extrabold">{{ $A['title'] }}</h1>
    <p class="soft mb-3">{{ $A['lead'] }}</p>
    @foreach ($errors->all() as $e)
        <p class="error" role="alert">{{ $e }}</p>
    @endforeach
    @include('ashby.passwords', ['passwords' => $passwords])

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['login']['title'] }}</h2>
    <form method="POST" action="/admin/logins" class="fields">
        @csrf
        <label>{{ $A['login']['name'] }} <input name="name" value="{{ old('name') }}" required></label>
        <label>{{ $A['login']['email'] }} <input type="email" name="email" value="{{ old('email') }}" required></label>
        <button class="btn btn-main">{{ $A['login']['button'] }}</button>
    </form>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['class']['title'] }}</h2>
    <form method="POST" action="/admin/classes" class="fields">
        @csrf
        <label>{{ $A['class']['name'] }} <input name="name" required></label>
        <label>{{ $A['class']['length'] }}
            <select name="length">
                <option value="slice">{{ $words['faculty']['length']['slice'] }}</option>
                <option value="full">{{ $words['faculty']['length']['full'] }}</option>
            </select></label>
        <label>{{ $A['class']['format'] }}
            <select name="format">
                <option value="workshop">{{ $words['faculty']['calendar']['format']['workshop'] }}</option>
                <option value="term">{{ $words['faculty']['calendar']['format']['term'] }}</option>
            </select></label>
        <label>{{ $A['class']['instructor'] }}
            <select name="instructor_id">
                @foreach ($instructors as $i)
                    <option value="{{ $i['id'] }}">{{ $i['name'] }}</option>
                @endforeach
            </select></label>
        <label>{{ $A['class']['teams'] }} <input type="number" name="teams" min="0" max="40" value="0"></label>
        <label>{{ $A['class']['capacity'] }} <input type="number" name="capacity" min="1"></label>
        <label>{{ $A['class']['timezone'] }}
            <select name="timezone">
                @foreach ($timezones as $z)
                    <option value="{{ $z }}" @selected($z === 'America/New_York')>{{ $z }}</option>
                @endforeach
            </select></label>
        <button class="btn btn-main">{{ $A['class']['button'] }}</button>
    </form>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['classes']['title'] }}</h2>
    @if (count($classes) === 0)
        <p class="soft">{{ $A['classes']['none'] }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="play-table">
                <thead><tr>@foreach ($A['classes']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($classes as $c)
                        <tr>
                            <td><a href="/faculty/{{ $c['id'] }}" class="underline">{{ $c['name'] }}</a></td>
                            <td>{{ $words['faculty']['calendar']['format'][$c['format']] }} · {{ $words['faculty']['length'][$c['length']] }}</td>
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
                                <form method="POST" action="/admin/classes/{{ $c['id'] }}/lead" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="instructor_id" aria-label="{{ $A['class']['instructor'] }}" class="rounded-lg border border-[#c9ced4] p-2">
                                        @foreach ($instructors as $i)
                                            <option value="{{ $i['id'] }}">{{ $i['name'] }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn">{{ $A['classes']['make_lead'] }}</button>
                                    <button class="btn" formaction="/admin/classes/{{ $c['id'] }}/co">{{ $A['classes']['add_co'] }}</button>
                                    @if ($c['can_delete'])
                                        <button class="btn btn-danger" formaction="/admin/classes/{{ $c['id'] }}/delete" title="{{ $A['classes']['delete_note'] }}">{{ $A['classes']['delete'] }}</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['people']['title'] }}</h2>
    <ul class="text-[13px]">
        @foreach ($instructors as $i)
            <li class="mb-1">{{ $i['name'] }} · {{ $i['email'] }} · {{ $A['people']['roles'][$i['role']] ?? $i['role'] }}
                @if ($i['role'] === 'faculty')
                    <form method="POST" action="/admin/logins/{{ $i['id'] }}/password" class="inline">@csrf<button class="btn ml-1 px-2 py-0.5 text-[13px]">{{ $A['people']['new_password'] }}</button></form>
                @endif
            </li>
        @endforeach
    </ul>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['reporting']['title'] }}</h2>
    @if ($reporting['enabled'] ?? false)
        <p class="soft mb-2 text-[13px]">{{ $A['reporting']['lead'] }}</p>
        <p class="mb-2"><code class="font-mono">{{ $reporting['url'] }}</code></p>
        @if (count($reporting['connections']) === 0)
            <p class="soft text-[13px]">{{ $A['reporting']['none'] }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="play-table">
                    <thead><tr>@foreach ($A['reporting']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($reporting['connections'] as $c)
                            <tr>
                                <td>{{ $c['client'] }}</td>
                                <td>{{ $c['by'] }}</td>
                                <td>{{ $c['last_used'] ?? $A['reporting']['never'] }}</td>
                                <td>
                                    @if ($c['active'])
                                        <form method="POST" action="/admin/reporting/{{ $c['id'] }}/revoke">
                                            @csrf
                                            <button class="btn">{{ $A['reporting']['revoke'] }}</button>
                                        </form>
                                    @else
                                        <span class="soft text-[13px]">{{ $A['reporting']['ended'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        <p class="soft text-[13px]">{{ $A['reporting']['off'] }}</p>
    @endif

    @if (! empty($tour))
        @include('ashby.tour', ['name' => 'admin', 'steps' => $tour, 'words' => $tourWords])
    @endif
    </x-staff>
</x-site>
