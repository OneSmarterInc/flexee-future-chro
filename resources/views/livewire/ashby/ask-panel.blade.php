{{-- Ask Claude, as in the marketing strategy sim: a button at the bottom right of every instructor page that opens a
     panel on the right, full screen on a phone. --}}
<div x-data="{ open: @js((bool) $notice) }" x-on:keydown.escape.window="open = false" data-test="ask">
    <button type="button" x-show="! open" x-on:click="open = true" class="btn btn-main fixed bottom-5 right-5 z-40 rounded-full px-5 py-3 shadow-xl" data-test="ask-open">{{ $W['button'] }}</button>
    <aside x-show="open" x-cloak class="fixed inset-0 z-50 flex flex-col overflow-y-auto bg-white shadow-2xl sm:inset-y-0 sm:left-auto sm:right-0 sm:w-[26rem] sm:border-l sm:border-[#d7dbe0]"
        role="dialog" aria-label="{{ $W['title'] }}" data-test="ask-panel">
        <div class="flex items-center justify-between border-b border-[#d7dbe0] px-5 py-3">
            <h2 class="font-bold">{{ $W['title'] }}</h2>
            <button type="button" x-on:click="open = false" class="soft text-sm underline" data-test="ask-close">{{ $W['close'] }}</button>
        </div>
        <div class="px-5 py-4">
            @if (! $on)
                <p class="text-sm" data-test="ask-off">{{ $W['off'] }}</p>
            @else
                <form wire:submit="ask" class="flex flex-wrap items-start gap-2">
                    <textarea wire:model="question" rows="2" maxlength="500" class="min-w-0 flex-1" placeholder="{{ $W['placeholder'] }}" aria-label="{{ $W['label'] }}" data-test="ask-question"></textarea>
                    <button type="submit" wire:loading.attr="disabled" class="btn btn-main" data-test="ask-send">{{ $W['send'] }}</button>
                    <span wire:loading class="soft text-sm"><x-wait-dots :label="$W['loading']" /></span>
                </form>
                <div class="mt-3 flex flex-col gap-1" data-test="ask-starters">
                    @foreach ($starters as $i => $s)
                        <button type="button" wire:click="starter({{ $i }})" class="btn text-left" data-test="ask-starter-{{ $i }}">{{ $s }}</button>
                    @endforeach
                </div>
                <p class="soft mt-2 text-[12px]">{{ $W['note'] }}</p>
                @if ($notice)
                    <p class="mt-2 text-sm font-semibold text-red-800" data-test="ask-notice">{{ $notice }}</p>
                @endif
                @foreach ($recent as $q)
                    <div class="card mt-3 text-sm" data-test="ask-answer-{{ $q->id }}">
                        <p class="font-semibold">{{ $q->question }}</p>
                        @if ($q->status === 'shown')
                            <p class="mt-1 whitespace-pre-line">{{ $q->answer }}</p>
                            @if ($q->lookups)
                                <p class="soft mt-2 text-[12px]">{{ $W['looked'] }} {{ implode('; ', array_column($q->lookups, 'label')) }}. {{ str_replace('{n}', (string) $q->figures_checked, $W['checked']) }}</p>
                            @endif
                        @else
                            <p class="soft mt-1">{{ $W['none'] }} {{ implode(' ', (array) $q->dropped) }}</p>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </aside>
</div>
