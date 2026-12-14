@php
    $C = $words['common'];
    $R = $words['readings'];
@endphp
<x-site :title="$R['title']" :sub="$C['company']" narrow here="readings">
    <div class="play">
        <h1>{{ $R['title'] }}</h1>
        <p class="soft">{{ $R['lead'] }}</p>
        <h2>{{ $R['lists']['before']['title'] }}</h2>
        <p>{{ $R['lists']['before']['lead'] }}</p>
        @include('ashby.readings-list', ['items' => $lists['before'], 'list' => 'before'])
        @if ($lists['year'] !== [])
            <h2>{{ $R['lists']['year']['title'] }}</h2>
            <p>{{ $R['lists']['year']['lead'] }}</p>
            @include('ashby.readings-list', ['items' => $lists['year'], 'list' => 'year'])
        @endif
        @if ($replayOpen && $lists['debrief'] !== [])
            <h2>{{ $R['lists']['debrief']['title'] }}</h2>
            <p>{{ $R['lists']['debrief']['lead'] }}</p>
            @include('ashby.readings-list', ['items' => $lists['debrief'], 'list' => 'debrief'])
        @elseif (! $replayOpen)
            <p class="soft text-[13px]">{{ $R['debrief_later'] }}</p>
        @endif
        <p><a href="/play" class="btn">{{ $R['back'] }}</a></p>
    </div>
</x-site>
