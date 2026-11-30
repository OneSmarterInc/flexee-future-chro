<nav class="my-4 flex flex-wrap gap-2" aria-label="Years">
    @foreach ($years as $y)
        <a href="{{ $base }}{{ $to }}/{{ $y['year'] }}" @class(['btn gap-2', 'btn-main' => $y['year'] === $year])>{{ $y['year'] }}
            <span @class(['pill text-[#101418]', 'pill-on' => $y['state'] === 'open'])>{{ $F['year'][$y['state']] }}</span></a>
    @endforeach
</nav>
