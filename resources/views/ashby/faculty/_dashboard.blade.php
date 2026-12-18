{{-- The administrator's figures at a glance (Marketing portal dashboard): totals, classes by stage, what needs you, what is next. --}}
@php
    $tw = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $tile = 'rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-[0_1px_2px_rgb(15_23_42/0.04)]';
    $cap = 'text-[11px] font-semibold tracking-wider text-slate-500 uppercase';
@endphp
<section aria-label="{{ $W['label'] }}" class="mb-6 grid gap-3" data-test="admin-dashboard">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="{{ $tile }}"><p class="{{ $cap }}">{{ $W['classes'] }}</p><p class="text-2xl font-bold text-brand" data-test="dash-classes">{{ $D['classes'] }}</p>
            <p class="mt-1 flex flex-wrap gap-1.5 text-[12px]">
                <span class="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-900">{{ $D['stages']['not_started'] }} {{ $W['stages']['not_started'] }}</span>
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-900">{{ $D['stages']['running'] }} {{ $W['stages']['running'] }}</span>
                <span class="rounded-full bg-mist px-2 py-0.5 font-semibold text-brand">{{ $D['stages']['done'] }} {{ $W['stages']['done'] }}</span>
            </p>
        </div>
        <div class="{{ $tile }}"><p class="{{ $cap }}">{{ $W['people'] }}</p><p class="text-2xl font-bold text-brand" data-test="dash-people">{{ number_format($D['people']) }}</p></div>
        @if ($forAdmin ?? true)
            <div class="{{ $tile }}"><p class="{{ $cap }}">{{ $W['instructors'] }}</p><p class="text-2xl font-bold text-brand">{{ $D['instructors'] }}</p></div>
            <div class="{{ $tile }}"><p class="{{ $cap }}">{{ $W['ai'] }}</p><p class="text-2xl font-bold text-brand" data-test="dash-ai">${{ number_format($D['ai'], 2) }}</p></div>
        @else
            <div class="{{ $tile }}"><p class="{{ $cap }}">{{ $W['teams'] }}</p><p class="text-2xl font-bold text-brand" data-test="dash-teams">{{ $D['teams'] }}</p></div>
            <div class="{{ $tile }}"><p class="{{ $cap }}">{{ $W['running'] }}</p><p class="text-2xl font-bold text-brand">{{ $D['stages']['running'] }}</p></div>
        @endif
    </div>
    <div class="grid gap-3 lg:grid-cols-2">
        <div class="{{ $tile }}" data-test="dash-attention">
            <p class="{{ $cap }} mb-1.5">{{ $W['attention_title'] }}</p>
            @forelse ($D['attention'] as $a)
                <p class="text-sm"><span class="mr-1.5 inline-block size-2 rounded-full bg-amber-500" aria-hidden="true"></span><a href="/faculty/{{ $a['id'] }}" class="underline">{{ $tw($W['attention'][$a['kind']], ['class' => $a['name']]) }}</a></p>
            @empty
                <p class="soft text-sm">{{ $W['attention_none'] }}</p>
            @endforelse
        </div>
        <div class="{{ $tile }}" data-test="dash-coming">
            <p class="{{ $cap }} mb-1.5">{{ $W['coming_title'] }}</p>
            @forelse ($D['coming'] as $c)
                <p class="text-sm"><a href="/faculty/{{ $c['id'] }}" class="underline">{{ $tw($W['coming'][$c['kind']], ['class' => $c['name'], 'year' => $c['year'], 'when' => $c['at']]) }}</a></p>
            @empty
                <p class="soft text-sm">{{ $W['coming_none'] }}</p>
            @endforelse
        </div>
    </div>
</section>
