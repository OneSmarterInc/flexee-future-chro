@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
    @include('ashby.faculty.pages._strip', ['to' => '/after'])

    <div x-data="{ tab: 'class' }">
        <div class="mb-3 flex flex-wrap gap-2" role="tablist">
            @foreach ($F['pages']['after']['tabs'] as $key => $label)
                <button type="button" role="tab" class="btn" x-bind:class="tab === '{{ $key }}' ? 'btn-main' : ''" x-bind:aria-selected="tab === '{{ $key }}'" x-on:click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div x-show="tab === 'class'" role="tabpanel">
            <livewire:ashby.board-teams :section-id="$section['id']" :year="$year" show="panel" />
        </div>
        <div x-show="tab === 'reading'" x-cloak role="tabpanel">
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $t($F['ai']['reading_title'], ['year' => $year]) }}</h2>
    @if ($ai['reading']['reading'] ?? null)
        <p class="mb-2">{{ $ai['reading']['reading'] }}</p>
    @elseif ($ai['reading']['reading_note'] ?? null)
        <p class="soft mb-2 text-[13px]">{{ $t($F['ai']['dropped'], ['note' => $ai['reading']['reading_note']]) }}</p>
    @endif
    @if ($ai['available'] && $aiOn('reading'))
        <form method="POST" action="{{ $base }}/years/{{ $year }}/reading">
            @csrf
            <button class="btn" title="{{ $t($F['ai']['reading_wait'], ['year' => $year]) }}" @disabled(collect($teams)->contains(fn ($r) => $r['status'] !== 'confirmed'))>
                {{ ($ai['reading']['reading'] ?? null) ? $F['ai']['reading_again'] : $F['ai']['reading_button'] }}</button>
        </form>
    @endif

        </div>
        <div x-show="tab === 'threads'" x-cloak role="tabpanel">
    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $F['threads']['title'] }}</h2>
    <p class="soft mb-2 text-[13px]">{{ $F['threads']['lead'] }}</p>
    <ul class="list-disc pl-5 text-[13px]">
        @foreach ($threads as $th)
            <li><b>{{ $th['choice'] }}</b> ({{ $th['from'] }}) → {{ $th['comes_back'] }} ({{ $th['returns'] }})</li>
        @endforeach
    </ul>

        </div>
    </div>
