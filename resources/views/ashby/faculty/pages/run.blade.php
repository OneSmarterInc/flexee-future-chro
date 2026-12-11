@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $state = collect($years)->firstWhere('year', $year)['state'] ?? 'not_open';
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $threads = array_values(array_filter($F['threads']['list'], fn ($x) => $x['from'] <= $year));
@endphp
    @include('ashby.faculty.pages._strip', ['to' => ''])

    <div id="open-close" class="card flex scroll-mt-24 flex-wrap items-center gap-3">
        @if ($state === 'not_open')
            <form method="POST" action="{{ $base }}/years/{{ $year }}/open">
                @csrf
                <button class="btn btn-main" @disabled(! $section['future'])>{{ $t($F['year']['open_button'], ['year' => $year]) }}</button>
            </form>
        @elseif ($state === 'open')
            <form method="POST" action="{{ $base }}/years/{{ $year }}/close">
                @csrf
                <button class="btn btn-main">{{ $t($F['year']['close_button'], ['year' => $year]) }}</button>
            </form>
        @endif
        @if ($state === 'open')
            <span class="soft text-[13px]">{{ $F['year']['close_note'] }}</span>
        @elseif ($state === 'closed')
            <span class="soft text-[13px]" data-test="year-closed-note">{{ $t($F['year']['closed_note'], ['year' => $year]) }}</span>
        @elseif ($state === 'not_open' && $year !== (int) collect($years)->first()['year'])
            <span class="soft text-[13px]">{{ $t($F['year']['open_note'], ['year' => $year]) }}</span>
        @endif
    </div>

    @if (! empty($teachLink))
        {{-- RW-D62: the segment has its own page now; Run the year keeps a link to it. --}}
        <p class="mt-4" data-test="run-teach-link"><a class="underline" href="/faculty/{{ $section['id'] }}/teach">{{ $t($F['run_teach_link'], ['title' => $teachLink]) }}</a></p>
    @endif

    <div id="teams" class="scroll-mt-24"></div>
    <livewire:ashby.board-teams :section-id="$section['id']" :year="$year" show="teams" />
