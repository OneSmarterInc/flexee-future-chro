@php
    $F = $words['faculty'];
    $S = $F['start'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
{{-- The five steps always show first, as a row of numbered tiles; what needs you and the rehearsal sit side by side under them. --}}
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
@php
    $doneCount = collect($start['steps'])->where('done', true)->count();
    $total = count($start['steps']);
@endphp
<section class="card my-0 order-first" data-test="setup-steps">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold">{{ $S['steps_title'] }}<x-tip k="start_steps" /></h2>
        <div class="flex items-center gap-3 text-[13px]">
            <span class="soft">{{ $doneCount === $total ? $S['steps_all_done'] : $t($S['steps_progress'], ['done' => $doneCount, 'total' => $total]) }}</span>
            <span class="h-2 w-36 overflow-hidden rounded-full bg-[#e3e7ea]" aria-hidden="true"><span class="block h-full rounded-full bg-accent" style="width: {{ $total ? round(100 * $doneCount / $total) : 0 }}%"></span></span>
        </div>
    </div>
    <ol class="stepper">
        @foreach ($start['steps'] as $i => $step)
            @php $isNext = $start['next'] === $i; @endphp
            <li @class(['stepper-item', 'is-done' => $step['done'], 'is-next' => $isNext])>
                <span class="stepper-dot" aria-hidden="true">{{ $step['done'] ? '✓' : $i + 1 }}</span>
                <span class="stepper-label"><span class="sr-only">{{ $i + 1 }}. </span>{{ $S['steps'][$step['key']] }}</span>
                <span class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                    <span @class(['pill', 'pill-done' => $step['done']])>{{ $step['done'] ? $S['done'] : $S['todo'] }}</span>
                    <a href="{{ $step['href'] }}" @class(['btn', 'btn-main' => $isNext])>{{ $isNext ? $S['do_now'] : $S['go'] }}</a>
                </span>
            </li>
        @endforeach
    </ol>
</section>
</div>
