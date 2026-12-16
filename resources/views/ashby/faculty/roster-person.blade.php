{{-- One person on People and teams: who they are and their status on the first line, their roles as chips on the second,
     what you can do on the third, with the rarer actions behind More (RW-D35; screen clean-up, 16 Dec 2026). --}}
<div class="px-3 py-2.5 text-[13.5px]" data-test="person">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <span class="avatar">{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</span>
        <span class="min-w-0 flex-1">
            <span class="font-semibold">{{ $p['name'] }}</span>
            <span class="soft ml-1 text-[12.5px]">{{ $p['email'] }}</span>
            @if ($p['seats'] !== null)
                <span class="sr-only">{{ \App\Ashby\Game\Seats::label($p['seats'], $seatNames, $words['common']['seats_all'], $words['common']['seats_none']) }}</span>
            @endif
        </span>
        <span @class(['pill', 'pill-done' => ! $p['paused'], 'bg-[#fdecea] text-[#b42318]' => $p['paused']])>{{ $p['paused'] ? $R['people']['paused'] : $R['people']['active'] }}</span>
        <span class="pill">{{ $p['paid'] ? $R['people']['paid'] : $R['people']['not_paid'] }}</span>
    </div>
    @if ($tm !== null)
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/seat" class="mt-2 flex flex-wrap items-center gap-1.5 pl-10" x-data>
            @csrf
            @foreach ($seats as $s)
                <label class="seat-chip">
                    <input type="checkbox" name="seats[]" value="{{ $s }}" class="accent-[#2fb67c]" @checked(in_array($s, $p['seats'] ?? [], true)) x-on:change="$el.form.requestSubmit()">
                    {{ $seatNames[$s] }}
                </label>
            @endforeach
            <noscript><button class="btn">{{ $R['teams']['seat'] }}</button></noscript>
        </form>
    @endif
    <div class="mt-2 flex flex-wrap items-center gap-1.5 pl-10" x-data="{ ask: false, more: false }" x-on:click.outside="more = false">
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/move" x-data x-show="! ask">
            @csrf
            <select name="team_id" aria-label="{{ $R['people']['move'] }}" class="w-auto min-h-8 rounded-md border border-[#c9ced4] bg-white px-2 py-1 text-[13px]" x-on:change="$el.form.requestSubmit()">
                <option value="" @selected($p['team'] === null)>{{ $p['team'] === null ? $R['people']['move'] : $R['people']['off_team'] }}</option>
                @foreach ($teams as $other)
                    <option value="{{ $other['id'] }}" @selected($p['team'] === $other['id'])>{{ $other['name'] }}</option>
                @endforeach
            </select>
        </form>
        <div class="btn-group [&_button]:px-2" x-show="! ask">
            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/reset" class="contents">@csrf<button>{{ $R['people']['reset'] }}</button></form>
            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/pause" class="contents">
                @csrf
                <input type="hidden" name="paused" value="{{ $p['paused'] ? 0 : 1 }}">
                <button>{{ $p['paused'] ? $R['people']['restore'] : $R['people']['pause'] }}</button>
            </form>
            <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/paid" class="contents">
                @csrf
                <input type="hidden" name="paid" value="{{ $p['paid'] ? 0 : 1 }}">
                <button>{{ $p['paid'] ? $R['people']['mark_unpaid'] : $R['people']['mark_paid'] }}</button>
            </form>
            <button type="button" class="text-[#b42318]" x-on:click="ask = true">{{ $R['people']['remove'] }}</button>
        </div>
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/remove" x-show="ask" x-cloak class="flex flex-wrap items-center gap-2 rounded-md border border-[#f3c4bf] bg-[#fdecea] px-2 py-1.5">
            @csrf
            <span class="text-[13px]">{{ $t($R['people']['remove_ask'], ['name' => $p['name']]) }}</span>
            <button class="btn btn-danger min-h-8 px-2.5 py-1 text-[13px]" data-test="remove-yes">{{ $R['people']['remove_yes'] }}</button>
            <button type="button" class="btn min-h-8 px-2.5 py-1 text-[13px]" x-on:click="ask = false">{{ $R['people']['remove_no'] }}</button>
        </form>
    </div>
</div>
