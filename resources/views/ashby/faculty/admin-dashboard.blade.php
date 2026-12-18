{{-- The administrator's dashboard (Vikram, 16 Dec 2026): the figures at a glance, then each class as a card with
     where it stands and one button to open it. Managing classes stays on Classes. --}}
@php
    $F = $words['faculty'];
    $W = $F['portal']['dashboard'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $pills = ['not_started' => 'bg-amber-100 text-amber-900', 'running' => 'bg-emerald-100 text-emerald-900', 'done' => 'bg-mist text-brand'];
@endphp
<x-site :title="$W['title']" :sub="$W['title']" :crumb="$W['title']">
    <x-staff :section-id="null" here="dashboard">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $W['title'] }}</h1>
            <p class="soft">{{ $W['lead'] }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="/admin/instructors" class="btn">{{ $F['nav']['instructors'] }}</a>
            <a href="/admin/classes/new" class="btn btn-main" data-test="make-class">{{ $F['admin']['make_button'] }}</a>
        </div>
    </div>

    @include('ashby.faculty._dashboard', ['D' => $dashboard, 'W' => $W])

    <section aria-labelledby="dash-classes-title" data-test="dash-class-list">
        <div class="mb-2 flex items-baseline justify-between gap-3">
            <h2 id="dash-classes-title" class="text-lg font-bold">{{ $W['classes_title'] }}</h2>
            <a href="/admin" class="text-sm underline">{{ $W['classes_all'] }}</a>
        </div>
        @if (count($sections) === 0)
            <p class="card soft">{{ $W['none'] }}</p>
        @endif
        <div class="grid gap-3 [grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))]">
            @foreach ($sections as $s)
                @php($st = $s['strip'])
                <article class="card my-0 flex flex-col gap-3" data-test="dash-class">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-bold text-brand">{{ $s['name'] }}</h3>
                            <p class="soft text-[12.5px]">{{ $st['format'] }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[12px] font-semibold whitespace-nowrap {{ $pills[$st['stage']] }}">{{ $st['stageLabel'] }}</span>
                    </div>
                    <dl class="grid grid-cols-3 gap-2 text-[13px]">
                        <div><dt class="soft text-[10.5px] font-semibold tracking-wider uppercase">{{ $F['portal']['strip']['year'] }}</dt><dd class="font-semibold text-brand">{{ $st['year'] }}</dd></div>
                        <div><dt class="soft text-[10.5px] font-semibold tracking-wider uppercase">{{ $W['people_label'] }}</dt><dd class="font-semibold text-brand">{{ $s['people'] }}</dd></div>
                        <div class="min-w-0"><dt class="soft text-[10.5px] font-semibold tracking-wider uppercase">{{ $W['lead_label'] }}</dt><dd class="truncate font-semibold text-brand">{{ $s['lead'] ?? '—' }}</dd></div>
                    </dl>
                    @if ($st['note'] !== '')
                        <p class="soft -mt-1 text-[12.5px]">{{ $st['note'] }}</p>
                    @endif
                    <a href="/faculty/{{ $s['id'] }}" class="btn btn-main mt-auto self-start">{{ $F['portal']['open_class'] }}</a>
                </article>
            @endforeach
        </div>
    </section>
    </x-staff>
</x-site>
