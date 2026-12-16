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
    <p class="mb-2">{{ $t($R['counts'], ['participants' => $counts['participants'], 'placed' => $counts['placed'], 'teams' => $counts['teams'] === 1 ? $R['teams_one'] : $t($R['teams_many'], ['count' => $counts['teams']])]) }}</p>
    @foreach ($errors->all() as $e)
        <p class="error" role="alert">{{ $e }}</p>
    @endforeach
    @if ($notice)
        <p class="error">{{ $notice }}</p>
    @endif
    <p class="soft mb-2 text-[13px]">{{ $mail ? $R['mail_on'] : $R['mail_off'] }}</p>
    @include('ashby.passwords', ['passwords' => $passwords])

    <div class="grid gap-4 md:grid-cols-2">
        <section class="card my-0">
            <h2 class="mb-1 text-xl font-bold">{{ $R['join']['title'] }}<x-tip k="roster_join" /></h2>
            <p class="soft mb-2 text-[13px]">{{ $R['join']['lead'] }}</p>
            @if ($joinLink)
                <p class="mb-2 flex items-center gap-2"><code class="min-w-0 truncate font-mono">{{ $joinLink }}</code> @include('ashby.copy', ['text' => $joinLink, 'P' => $P])</p>
            @else
                <p class="soft mb-2">{{ $R['join']['none'] }}</p>
            @endif
            <div class="flex flex-wrap items-end gap-2">
                <form method="POST" action="{{ $base }}/join-code">
                    @csrf
                    <button @class(['btn', 'btn-main' => ! $joinLink])>{{ $joinLink ? $R['join']['replace'] : $R['join']['make'] }}</button>
                </form>
                <form method="POST" action="{{ $base }}/capacity" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="field">{{ $R['join']['limit'] }}
                        <input type="number" name="capacity" min="1" value="{{ $section['capacity'] }}" placeholder="{{ $R['join']['no_limit'] }}" class="max-w-[120px]">
                    </label>
                    <button class="btn">{{ $R['join']['save_limit'] }}</button>
                </form>
            </div>
        </section>
        <section class="card my-0">
            <h2 class="mb-1 text-xl font-bold">{{ $R['add']['title'] }}<x-tip k="roster_add" /></h2>
            <p class="soft mb-2 text-[13px]">{{ $R['add']['hint'] }}</p>
            <form method="POST" action="{{ $base }}/add">
                @csrf
                <textarea name="list" rows="3" aria-label="{{ $R['add']['title'] }}" class="{{ $box }} w-full" required>{{ old('list') }}</textarea>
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
        </section>
    </div>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $R['teams']['title'] }}<x-tip k="roster_teams" /></h2>
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ $base }}/teams/form">@csrf<button class="btn btn-main">{{ $R['teams']['form'] }}</button></form>
        <form method="POST" action="{{ $base }}/teams">@csrf<button class="btn">{{ $R['teams']['new'] }}</button></form>
    </div>
    @foreach ($teams as $tm)
        <div class="card">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <form method="POST" action="{{ $base }}/teams/{{ $tm['id'] }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input name="name" value="{{ $tm['name'] }}" aria-label="{{ $R['teams']['rename'] }}" class="{{ $box }} max-w-[220px]" required>
                    <button class="btn">{{ $R['teams']['rename'] }}</button>
                    @if ($tm['can_delete'])
                        <button class="btn btn-danger" formaction="{{ $base }}/teams/{{ $tm['id'] }}/delete">{{ $R['teams']['delete'] }}</button>
                    @endif
                    <span class="soft text-[13px]">{{ $count(count($tm['members'])) }}@if ($tm['size_note']) · {{ count($tm['members']) === 1 ? $R['teams']['size_note_one'] : $t($R['teams']['size_note'], ['count' => count($tm['members'])]) }}@endif</span>
                </form>
                @if ($tm['see'])
                    <a href="{{ $tm['see'] }}" class="btn btn-main">{{ $R['teams']['see'] }}</a>
                @endif
            </div>
            @if (count($tm['members']) === 0)
                <p class="soft mt-2 text-[13px]">{{ $R['teams']['empty'] }}</p>
            @endif
            @foreach ($tm['members'] as $id)
                @include('ashby.faculty.roster-person', ['p' => $byId[$id], 'tm' => $tm])
            @endforeach
        </div>
    @endforeach

    @if (count($unplacedPeople) > 0)
        <div class="card">
            <h2 class="mb-1 text-lg font-bold">{{ $R['people']['unplaced'] }} <span class="soft text-[14px] font-normal">· {{ $count(count($unplacedPeople)) }}</span></h2>
            @foreach ($unplacedPeople as $p)
                @include('ashby.faculty.roster-person', ['p' => $p, 'tm' => null])
            @endforeach
        </div>
    @endif

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $R['instructors'] }}<x-tip k="roster_instructors" /></h2>
    <ul class="text-[13px]">
        @foreach ($instructors as $i)
            <li>{{ $i['name'] }} · {{ $i['email'] }}@if ($i['lead']) ({{ $R['lead_label'] }})@endif</li>
        @endforeach
    </ul>
    </x-staff>
</x-site>
