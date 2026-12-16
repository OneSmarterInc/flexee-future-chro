@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
<x-site :title="$F['title']" :sub="$words['common']['company']">
    <x-staff :section-id="null" here="classes">
    <h1 class="mb-2 text-2xl font-bold tracking-tight">{{ $F['title'] }}</h1>
    <p class="soft mb-4">{{ $F['lead'] }}</p>
    @if (count($sections) === 0)
        <p>{{ $F['no_classes'] }}</p>
    @endif
    {{-- One card for each class, as in the Marketing portal: where it stands, the year now, and one main button. --}}
    <div class="grid gap-4 [grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr))]" data-test="class-cards">
        @foreach ($sections as $s)
            @php($st = $s['strip'])
            @php($pill = ['not_started' => 'bg-amber-100 text-amber-900', 'running' => 'bg-emerald-100 text-emerald-900', 'done' => 'bg-mist text-brand'][$st['stage']])
            <article class="card my-0 flex flex-col gap-3" data-test="class-card">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="truncate text-lg font-bold text-brand">{{ $s['name'] }}</h2>
                        <p class="soft text-[13px]">{{ $st['format'] }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[12.5px] font-semibold whitespace-nowrap {{ $pill }}">{{ $st['stageLabel'] }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <div><dt class="soft text-[11px] font-semibold tracking-wider uppercase">{{ $F['portal']['strip']['year'] }}</dt><dd class="font-semibold text-brand">{{ $st['year'] }}</dd>@if ($st['note'] !== '')<dd class="soft text-[12.5px]">{{ $st['note'] }}</dd>@endif</div>
                    <div><dt class="soft text-[11px] font-semibold tracking-wider uppercase">{{ $F['portal']['teams'] }}</dt><dd class="font-semibold text-brand">{{ $s['teams'] === 1 ? $F['teams_count_one'] : $t($F['teams_count'], ['count' => $s['teams']]) }}</dd></div>
                </dl>
                <a href="/faculty/{{ $s['id'] }}" class="btn btn-main mt-auto self-start">{{ $F['portal']['open_class'] }}</a>
            </article>
        @endforeach
    </div>
    <h2 class="mt-8 mb-1 text-xl font-bold">{{ $F['sample_button'] }}</h2>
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
    </x-staff>
</x-site>
