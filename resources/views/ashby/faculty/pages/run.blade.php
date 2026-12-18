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
        <x-tip k="run_open_close" />
    </div>

    @if (! empty($teachLink) && ! empty($teach))
        {{-- RW-D67: the teaching plan opens over Run the year, half the page wide; Maximize for projecting, Close back to the team rows. --}}
        <div x-data="{ open: @js(request()->has('teach')), max: false }" x-on:keydown.escape.window="open = false">
            <p class="mt-4" data-test="run-teach-link"><button type="button" class="underline" x-on:click="open = true">{{ preg_replace('/\?\.$/', '?', $t($F['run_teach_link'], ['title' => $teachLink])) }}</button></p>
            <div class="teach-pop" x-show="open" x-cloak x-bind:class="{ 'max': max }" role="dialog" aria-modal="false" aria-label="{{ $F['pages']['teach']['title'] }}" data-test="teach-pop">
                <div class="teach-pop-bar">
                    <b>{{ $F['pages']['teach']['title'] }}</b>
                    <span class="ml-auto flex gap-2">
                        <button type="button" class="btn" x-on:click="max = ! max" x-text="max ? @js($F['teach_pop']['restore']) : @js($F['teach_pop']['maximize'])">{{ $F['teach_pop']['maximize'] }}</button>
                        <button type="button" class="btn" x-on:click="open = false" data-test="teach-pop-close">{{ $F['teach_pop']['close'] }}</button>
                    </span>
                </div>
                <div class="teach-pop-body">
                    @include('ashby.faculty.pages._teach')
                </div>
            </div>
        </div>
    @endif

    <div id="teams" class="scroll-mt-24"></div>
    <livewire:ashby.board-teams :section-id="$section['id']" :year="$year" show="teams" />
