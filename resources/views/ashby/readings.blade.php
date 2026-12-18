@php
    $C = $words['common'];
    $R = $words['readings'];
    $icon = fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
@endphp
<x-site :title="$R['title']" :sub="$C['company']" here="readings">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $R['title'] }}</h1>
            <p class="soft">{{ $R['lead'] }}</p>
        </div>
        <x-page-guide key="readings" :guide="$C['page_help']['pages']['readings']" :labels="$C['page_help']['labels']" />
    </div>
    <div class="grid gap-4">
            <section class="card sec">
                <header class="sec-head">
                    <span class="sec-icon">{!! $icon('M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5') !!}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold">{{ $R['lists']['before']['title'] }}<x-tip k="readings_before" pack="common" /></h2>
                        <p class="soft text-[13px]">{{ $R['lists']['before']['lead'] }}</p>
                    </div>
                </header>
                @include('ashby.readings-list', ['items' => $lists['before'], 'list' => 'before'])
            </section>
        @if ($lists['year'] !== [])
            <section class="card sec">
                <header class="sec-head">
                    <span class="sec-icon">{!! $icon('M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5') !!}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold">{{ $R['lists']['year']['title'] }}<x-tip k="readings_year" pack="common" /></h2>
                        <p class="soft text-[13px]">{{ $R['lists']['year']['lead'] }}</p>
                    </div>
                </header>
                @include('ashby.readings-list', ['items' => $lists['year'], 'list' => 'year'])
            </section>
        @endif
        @if ($replayOpen && $lists['debrief'] !== [])
            <section class="card sec">
                <header class="sec-head">
                    <span class="sec-icon">{!! $icon('M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5') !!}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold">{{ $R['lists']['debrief']['title'] }}</h2>
                        <p class="soft text-[13px]">{{ $R['lists']['debrief']['lead'] }}</p>
                    </div>
                </header>
                @include('ashby.readings-list', ['items' => $lists['debrief'], 'list' => 'debrief'])
            </section>
        @elseif (! $replayOpen)
            <p class="card soft text-[14px]">{{ $R['debrief_later'] }}</p>
        @endif
    </div>
    <p class="mt-4"><a href="/play" class="btn">{{ $R['back'] }}</a></p>
</x-site>
