<div class="flex items-center gap-2" wire:poll.60s
    x-data="{ bell: false, find: false }"
    x-on:keydown.window="
        if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); find = true; bell = false; $nextTick(() => $refs.q.focus()) }
        else if ($event.key === '/' && ! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName) && ! document.activeElement.isContentEditable) { $event.preventDefault(); find = true; bell = false; $nextTick(() => $refs.q.focus()) }
        else if ($event.key === 'Escape') { find = false; bell = false }"
    x-on:click.outside="find = false; bell = false">
    <div class="relative">
        <button type="button" class="btn" x-on:click="find = ! find; bell = false; $nextTick(() => find && $refs.q.focus())" x-bind:aria-expanded="find" aria-label="{{ $W['search']['label'] }}" data-test="search-open">{{ $W['search']['label'] }} <span class="soft text-[12px]">{{ $W['search']['hint'] }}</span></button>
        <div class="absolute right-0 z-20 mt-1 w-[min(90vw,26rem)] rounded-lg border border-[#d7dbe0] bg-white p-3 shadow-lg" x-show="find" x-cloak role="dialog" aria-label="{{ $W['search']['label'] }}">
            <input type="search" x-ref="q" wire:model.live.debounce.300ms="query" placeholder="{{ $W['search']['placeholder'] }}" class="w-full" autocomplete="off" data-test="search-input">
            @if (mb_strlen(trim($query)) >= 2)
                @if (count($hits))
                    <ul class="mt-2 max-h-80 overflow-y-auto text-[14px]" data-test="search-hits">
                        @php $group = null; @endphp
                        @foreach ($hits as $hit)
                            @if ($hit['group'] !== $group)
                                @php $group = $hit['group']; @endphp
                                <li class="soft mt-2 text-[12px] font-semibold">{{ $group }}</li>
                            @endif
                            <li><a href="{{ $hit['href'] }}" class="block rounded px-2 py-1 no-underline hover:bg-[#f6f7f8]">{{ $hit['label'] }}</a></li>
                        @endforeach
                    </ul>
                @else
                    <p class="soft mt-2 text-[13px]" data-test="search-none">{{ $W['search']['none'] }}</p>
                @endif
            @endif
        </div>
    </div>
    <div class="relative">
        <button type="button" class="btn" x-on:click="bell = ! bell; find = false" x-bind:aria-expanded="bell" aria-label="{{ $W['bell']['label'] }}" data-test="bell">
            {{ $W['bell']['label'] }}@if (count($items)) <span class="ml-1 rounded-full bg-[#101418] px-1.5 text-[12px] text-white" data-test="bell-count">{{ count($items) }}</span>@endif
        </button>
        <div class="absolute right-0 z-20 mt-1 w-[min(90vw,24rem)] rounded-lg border border-[#d7dbe0] bg-white p-3 shadow-lg" x-show="bell" x-cloak role="dialog" aria-label="{{ $W['bell']['label'] }}">
            @if (count($items))
                <ul class="text-[14px]" data-test="bell-items">
                    @foreach ($items as $item)
                        <li><a href="{{ $item['href'] }}" class="block rounded px-2 py-1 no-underline hover:bg-[#f6f7f8]">{{ $item['text'] }}</a></li>
                    @endforeach
                </ul>
            @else
                <p class="soft text-[13px]" data-test="bell-empty">{{ $W['bell']['empty'] }}</p>
            @endif
        </div>
    </div>
</div>
