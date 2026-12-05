@php
    $F = $words['faculty'];
    $S = $F['start'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
<div class="card">
    <h2 class="mb-1 text-xl font-bold">{{ $S['now_title'] }}</h2>
    <p class="mb-3">{{ $t($S['now'][$start['now']['key']], $start['now']['vars']) }}</p>
    <a href="{{ $start['now']['href'] }}" class="btn btn-main">{{ $S['go'] }}</a>
</div>
<ol class="my-4 flex flex-col gap-2">
    @foreach ($start['steps'] as $i => $step)
        <li class="card my-0 flex flex-wrap items-center justify-between gap-3">
            <span><span class="soft mr-2">{{ $i + 1 }}</span><b>{{ $S['steps'][$step['key']] }}</b></span>
            <span class="flex items-center gap-3">
                <span @class(['pill', 'pill-on' => $step['done']])>{{ $step['done'] ? $S['done'] : $S['todo'] }}</span>
                <a href="{{ $step['href'] }}" class="btn">{{ $S['go'] }}</a>
            </span>
        </li>
    @endforeach
</ol>
@php $R = $F['rehearsal']; @endphp
<div class="card">
    <h2 class="mb-1 text-xl font-bold">{{ $R['title'] }}</h2>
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
</div>
