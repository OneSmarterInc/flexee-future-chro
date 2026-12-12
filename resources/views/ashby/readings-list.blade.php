{{-- RW-D56: one list of readings. Links open the publisher's own page; RW-D59 adds the saved copy and our own summary. --}}
@php $R = app(\App\Ashby\Content\ContentPack::class)->file('readings'); @endphp
<ul class="grid gap-3 pl-0" data-test="readings-{{ $list }}">
    @foreach ($items as $r)
        <li class="list-none">
            <a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold underline">{{ $r['title'] }}</a>
            <div class="soft text-[13px]">{{ $r['source'] }}@if ($r['when'] !== '' && ($list ?? '') !== 'year-brief') · {{ $r['when'] }}@endif · <a href="{{ $r['saved'] }}" target="_blank" rel="noopener noreferrer" class="underline" title="{{ $R['saved_copy_hint'] }}" data-test="saved-copy">{{ $R['saved_copy'] }}</a></div>
            <p class="mt-1 mb-0">{{ $r['why'] }}</p>
            @if (($r['summary'] ?? '') !== '')
                {{-- Item 39: the reason to read comes first; our summary waits in a fold. --}}
                <details class="mt-1 text-[14px]" data-test="reading-summary"><summary class="soft cursor-pointer">{{ $R['summary_fold'] }}</summary><p class="soft mt-1 mb-0">{{ $r['summary'] }}</p></details>
            @endif
        </li>
    @endforeach
</ul>
