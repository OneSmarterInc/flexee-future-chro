{{-- RW-D56: one list of readings. Links open the publisher's own page. --}}
<ul class="grid gap-3 pl-0" data-test="readings-{{ $list }}">
    @foreach ($items as $r)
        <li class="list-none">
            <a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold underline">{{ $r['title'] }}</a>
            <div class="soft text-[13px]">{{ $r['source'] }}@if ($r['when'] !== '') · {{ $r['when'] }}@endif</div>
            <p class="mt-1 mb-0">{{ $r['why'] }}</p>
        </li>
    @endforeach
</ul>
