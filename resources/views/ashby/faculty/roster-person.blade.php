{{-- One person on People and teams: who they are first, what you can do second (RW-D35). Tighter spacing
     (screen clean-up, 16 Dec 2026). --}}
<div class="mt-2 border-t border-slate-200 pt-2 text-[13.5px]" data-test="person">
    <div class="min-w-0">
    <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
        <span class="font-semibold">{{ $p['name'] }}</span>
        <span class="soft">{{ $p['email'] }}</span>
        @if ($p['seats'] !== null)
            <span>{{ \App\Ashby\Game\Seats::label($p['seats'], $seatNames, $words['common']['seats_all'], $words['common']['seats_none']) }}</span>
        @endif
        <span @class(['font-semibold', 'text-[#1a7f37]' => ! $p['paused'], 'error' => $p['paused']])>{{ $p['paused'] ? $R['people']['paused'] : $R['people']['active'] }}</span>
        <span class="soft">{{ $p['paid'] ? $R['people']['paid'] : $R['people']['not_paid'] }}</span>
    </div>
    @if ($tm !== null)
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/seat" class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px]" x-data>
            @csrf
            @foreach ($seats as $s)
                <label class="flex items-center gap-1">
                    <input type="checkbox" name="seats[]" value="{{ $s }}" @checked(in_array($s, $p['seats'] ?? [], true)) x-on:change="$el.form.requestSubmit()">
                    {{ $seatNames[$s] }}
                </label>
            @endforeach
            <noscript><button class="btn">{{ $R['teams']['seat'] }}</button></noscript>
        </form>
    @endif
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-1.5" x-data="{ ask: false }">
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/reset" x-show="! ask">@csrf<button class="btn">{{ $R['people']['reset'] }}</button></form>
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/move" x-data x-show="! ask">
            @csrf
            <select name="team_id" aria-label="{{ $R['people']['move'] }}" class="{{ $box }}" x-on:change="$el.form.requestSubmit()">
                <option value="" @selected($p['team'] === null)>{{ $p['team'] === null ? $R['people']['move'] : $R['people']['off_team'] }}</option>
                @foreach ($teams as $other)
                    <option value="{{ $other['id'] }}" @selected($p['team'] === $other['id'])>{{ $other['name'] }}</option>
                @endforeach
            </select>
        </form>
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/pause" x-show="! ask">
            @csrf
            <input type="hidden" name="paused" value="{{ $p['paused'] ? 0 : 1 }}">
            <button class="btn">{{ $p['paused'] ? $R['people']['restore'] : $R['people']['pause'] }}</button>
        </form>
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/paid" x-show="! ask">
            @csrf
            <input type="hidden" name="paid" value="{{ $p['paid'] ? 0 : 1 }}">
            <button class="btn">{{ $p['paid'] ? $R['people']['mark_unpaid'] : $R['people']['mark_paid'] }}</button>
        </form>
        <button type="button" class="btn btn-danger" x-show="! ask" x-on:click="ask = true">{{ $R['people']['remove'] }}</button>
        <form method="POST" action="{{ $base }}/people/{{ $p['id'] }}/remove" x-show="ask" x-cloak class="flex flex-wrap items-center gap-2">
            @csrf
            <span class="text-[13px]">{{ $t($R['people']['remove_ask'], ['name' => $p['name']]) }}</span>
            <button class="btn btn-danger" data-test="remove-yes">{{ $R['people']['remove_yes'] }}</button>
            <button type="button" class="btn" x-on:click="ask = false">{{ $R['people']['remove_no'] }}</button>
        </form>
    </div>
</div>
