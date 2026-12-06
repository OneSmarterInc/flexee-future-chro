@php
    $R = $words['faculty']['roster'];
    $seatNames = $words['common']['seats'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'].'/roster';
    $byId = collect($people)->keyBy('id');
    $box = 'rounded-lg border border-[#c9ced4] p-2';
@endphp
<x-site :title="$R['title']" :sub="$R['title'].' · '.$section['name']">
    <x-staff :section-id="$section['id']" here="roster">
    <h1 class="mb-2 text-3xl font-extrabold">{{ $R['title'] }}</h1>
    <p class="soft mb-2">{{ $R['lead'] }}</p>
    <p class="mb-2">{{ $t($R['counts'], ['participants' => $counts['participants'], 'placed' => $counts['placed'], 'teams' => $counts['teams'] === 1 ? $R['teams_one'] : $t($R['teams_many'], ['count' => $counts['teams']])]) }}</p>
    @foreach ($errors->all() as $e)
        <p class="error" role="alert">{{ $e }}</p>
    @endforeach
    @if ($notice)
        <p class="error">{{ $notice }}</p>
    @endif
    <p class="soft mb-2 text-[13px]">{{ $mail ? $R['mail_on'] : $R['mail_off'] }}</p>
    @include('ashby.passwords', ['passwords' => $passwords])

    <h2 class="mt-7 mb-1 text-xl font-bold">{{ $R['add']['title'] }}</h2>
    <p class="soft mb-2 text-[13px]">{{ $R['add']['hint'] }}</p>
    <form method="POST" action="{{ $base }}/add">
        @csrf
        <textarea name="list" rows="5" aria-label="{{ $R['add']['title'] }}" class="{{ $box }} w-full" required>{{ old('list') }}</textarea>
        <div class="mt-1.5 flex flex-wrap items-end gap-2">
            <label class="field">{{ $R['add']['to_team'] }}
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

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $R['join']['title'] }}</h2>
    @if ($joinLink)
        <p class="mb-2"><code class="font-mono">{{ $joinLink }}</code></p>
    @else
        <p class="soft mb-2">{{ $R['join']['none'] }}</p>
    @endif
    <div class="flex flex-wrap items-end gap-2">
        <form method="POST" action="{{ $base }}/join-code">
            @csrf
            <button class="btn">{{ $joinLink ? $R['join']['replace'] : $R['join']['make'] }}</button>
        </form>
        <form method="POST" action="{{ $base }}/capacity" class="flex flex-wrap items-end gap-2">
            @csrf
            <label class="field">{{ $R['join']['limit'] }}
                <input type="number" name="capacity" min="1" value="{{ $section['capacity'] }}" placeholder="{{ $R['join']['no_limit'] }}" class="max-w-[120px]">
            </label>
            <button class="btn">{{ $R['join']['save_limit'] }}</button>
        </form>
    </div>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $R['teams']['title'] }}</h2>
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ $base }}/teams/form">@csrf<button class="btn btn-main">{{ $R['teams']['form'] }}</button></form>
        <form method="POST" action="{{ $base }}/teams">@csrf<button class="btn">{{ $R['teams']['new'] }}</button></form>
    </div>
    @foreach ($teams as $tm)
        <div class="card">
            <form method="POST" action="{{ $base }}/teams/{{ $tm['id'] }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input name="name" value="{{ $tm['name'] }}" aria-label="{{ $R['teams']['rename'] }}" class="{{ $box }} max-w-[220px]" required>
                <button class="btn">{{ $R['teams']['rename'] }}</button>
                @if ($tm['can_delete'])
                    <button class="btn btn-danger" formaction="{{ $base }}/teams/{{ $tm['id'] }}/delete">{{ $R['teams']['delete'] }}</button>
                @endif
                @if ($tm['size_note'])
                    <span class="error text-[13px]">{{ $t($R['teams']['size_note'], ['count' => count($tm['members'])]) }}</span>
                @endif
            </form>
            @if (count($tm['members']) === 0)
                <p class="soft mt-2 text-[13px]">{{ $R['teams']['empty'] }}</p>
            @endif
            <ul class="mt-2 text-[13px]">
                @foreach ($tm['members'] as $id)
                    <li class="mb-1">
                        <form method="POST" action="{{ $base }}/people/{{ $id }}/seat" class="flex flex-wrap items-center gap-x-3 gap-y-1" x-data>
                            @csrf
                            <span>{{ $byId[$id]['name'] ?? '' }} ·</span>
                            @foreach ($seats as $s)
                                <label class="flex items-center gap-1">
                                    <input type="checkbox" name="seats[]" value="{{ $s }}" @checked(in_array($s, $byId[$id]['seats'] ?? [], true)) x-on:change="$el.form.requestSubmit()">
                                    {{ $seatNames[$s] }}
                                </label>
                            @endforeach
                            <noscript><button class="btn">{{ $R['teams']['seat'] }}</button></noscript>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $R['people']['title'] }}</h2>
    <div class="overflow-x-auto">
        <table class="play-table">
            <thead><tr>@foreach ($R['people']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($people as $p)
                    <tr>
                        <td class="whitespace-nowrap">{{ $p['name'] }}</td>
                        <td class="text-[13px] whitespace-nowrap">{{ $p['email'] }}</td>
                        <td>
                            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/move" x-data>
                                @csrf
                                <select name="team_id" aria-label="{{ $R['people']['move'] }}" class="{{ $box }}" x-on:change="$el.form.requestSubmit()">
                                    <option value="">{{ $R['people']['off_team'] }}</option>
                                    @foreach ($teams as $tm)
                                        <option value="{{ $tm['id'] }}" @selected($p['team'] === $tm['id'])>{{ $tm['name'] }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="min-w-[15rem] text-[13px]">{{ $p['seats'] === null ? $R['people']['unplaced'] : \App\Ashby\Game\Seats::label($p['seats'], $seatNames, $words['common']['seats_all'], $words['common']['seats_none']) }}</td>
                        <td>
                            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/pause" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="paused" value="{{ $p['paused'] ? 0 : 1 }}">
                                <button class="btn">{{ $p['paused'] ? $R['people']['restore'] : $R['people']['pause'] }}</button>
                                <span class="soft text-[13px]">{{ $p['paused'] ? $R['people']['paused'] : $R['people']['active'] }}</span>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/paid">
                                @csrf
                                <input type="hidden" name="paid" value="{{ $p['paid'] ? 0 : 1 }}">
                                <button class="btn">{{ $p['paid'] ? $R['people']['paid'] : $R['people']['not_paid'] }}</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/reset" class="flex flex-wrap items-center gap-2" x-data="{ ask: false }">
                                @csrf
                                <button class="btn" x-show="! ask">{{ $R['people']['reset'] }}</button>
                                <button type="button" class="btn btn-danger" x-show="! ask" x-on:click="ask = true">{{ $R['people']['remove'] }}</button>
                                <span x-show="ask" x-cloak class="text-[13px]">{{ $t($R['people']['remove_ask'], ['name' => $p['name']]) }}</span>
                                <button class="btn btn-danger" x-show="ask" x-cloak formaction="{{ $base }}/people/{{ $p['id'] }}/remove" data-test="remove-yes">{{ $R['people']['remove_yes'] }}</button>
                                <button type="button" class="btn" x-show="ask" x-cloak x-on:click="ask = false">{{ $R['people']['remove_no'] }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $R['instructors'] }}</h2>
    <ul class="text-[13px]">
        @foreach ($instructors as $i)
            <li>{{ $i['name'] }} · {{ $i['email'] }}@if ($i['lead']) ({{ $R['lead_label'] }})@endif</li>
        @endforeach
    </ul>
    </x-staff>
</x-site>
