<button type="button" class="btn ml-1 px-2 py-0.5 text-[13px]" x-data="{ done: false }" data-copy="{{ $text }}"
    x-on:click="navigator.clipboard.writeText($el.dataset.copy).then(() => { done = true; setTimeout(() => done = false, 1500) })"
    x-text="done ? @js($P['copied']) : @js($label ?? $P['copy'])">{{ $label ?? $P['copy'] }}</button>
