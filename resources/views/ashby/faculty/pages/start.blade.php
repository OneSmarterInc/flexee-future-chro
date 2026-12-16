@php
    $F = $words['faculty'];
    $S = $F['start'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
{{-- Started: what needs you and the rehearsal side by side, the five steps under them. Not started: the steps first. --}}
<div class="flex flex-col gap-4">
<div class="grid items-stretch gap-4 lg:grid-cols-2">
@if ($start['next'] === false)
<div class="card my-0">
    <h2 class="mb-1 text-xl font-bold">{{ $S['now_title'] }}<x-tip k="start_now" /></h2>
    <p class="mb-3">{{ $t($S['now'][$start['now']['key']], $start['now']['vars']) }}</p>
    <a href="{{ $start['now']['href'] }}" class="btn btn-main">{{ $S['go'] }}</a>
</div>
@endif
@php $R = $F['rehearsal']; @endphp
<div class="card my-0">
    <h2 class="mb-1 text-xl font-bold">{{ $R['title'] }}<x-tip k="start_rehearsal" /></h2>
    <p class="soft mb-3">{{ $R['lead'] }}</p>
    @if ($section['future'])
        <form method="POST" action="/faculty/{{ $section['id'] }}/rehearsal" class="mb-2 inline">
            @csrf
            <button class="btn btn-main">{{ $R['open'] }}</button>
        </form>
        <form method="POST" action="/faculty/{{ $section['id'] }}/rehearsal/again" class="inline">
            @csrf
            <button class="btn">{{ $R['again'] }}</button>
        </form>
        <p class="soft mt-2 text-[13px]">{{ $R['again_note'] }}</p>
    @else
        <p class="error">{{ $R['need_future'] }}</p>
    @endif
    @if ($start['see'])
        <a href="{{ $start['see']['href'] }}" class="btn mt-2">{{ $t($S['see_team'], ['team' => $start['see']['team']]) }}</a>
    @endif
</div>
</div>
<details @class(['my-0', 'order-first' => ! $start['started']]) @if (! $start['started']) open @endif>
    <summary class="soft cursor-pointer text-[14px]">{{ $start['started'] ? $S['show_steps'] : $S['steps_title'] }}<x-tip k="start_steps" /></summary>
    <ol class="mt-3 flex flex-col gap-2">
        @foreach ($start['steps'] as $i => $step)
            @php $isNext = $start['next'] === $i; @endphp
            <li @class(['card my-0 flex flex-wrap items-center justify-between gap-3', 'border-brand' => $isNext, 'bg-[#f6fbf7]' => $step['done']])>
                <span><span class="soft mr-2">{{ $i + 1 }}</span><b>{{ $S['steps'][$step['key']] }}</b></span>
                <span class="flex items-center gap-3">
                    <span @class(['pill', 'pill-done' => $step['done']])>{{ $step['done'] ? '✓ '.$S['done'] : $S['todo'] }}</span>
                    <a href="{{ $step['href'] }}" @class(['btn', 'btn-main' => $isNext])>{{ $isNext ? $S['do_now'] : $S['go'] }}</a>
                </span>
            </li>
        @endforeach
    </ol>
</details>
</div>
