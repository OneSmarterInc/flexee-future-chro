@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
    <div class="card">
        <h2 class="mb-1 text-xl font-bold">{{ $F['future']['title'] }}</h2>
        <p class="soft mb-2">{{ $F['future']['lead'] }}</p>
        @if ($section['future'])
            <p class="mb-2"><b>{{ $t($section['future_drawn'] ? $F['future']['drawn'] : $F['future']['chosen'], ['future' => $F['future']['names'][$section['future']]]) }}</b>
                <span class="soft">{{ $F['future']['notes'][$section['future']] }}</span></p>
        @else
            <p class="soft mb-2"><b>{{ $F['future']['none'] }}</b></p>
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
                            <input type="radio" name="future" value="{{ $f }}" class="mt-1" @checked($section['future'] === $f) required>
                            <span><b>{{ $f === 'draw' ? $F['future']['draw'] : $F['future']['names'][$f] }}.</b> {{ $F['future']['means'][$f] }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <button class="btn btn-main">{{ $F['future']['choose'] }}</button>
            </form>
        @endif
    </div>

    <div class="card" data-test="guided">
        <h2 class="mb-1 text-xl font-bold">{{ $F['guided']['title'] }}</h2>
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

    <div class="card">
        <h2 class="mb-1 text-xl font-bold">{{ $F['calendar']['title'] }} · {{ $F['calendar']['format'][$section['format']] }}</h2>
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

    <div class="card">
        <h2 class="mb-1 text-xl font-bold">{{ $F['ai']['title'] }}</h2>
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

