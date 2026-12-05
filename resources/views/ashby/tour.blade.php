<div class="play-tour" x-data="{
        open: true, i: 0, steps: @js($steps), lit: null,
        show() {
            if (this.lit) { this.lit.classList.remove('tour-on'); this.lit = null; }
            const a = this.steps[this.i].anchor;
            const el = a ? document.querySelector('[data-tour=&quot;' + a + '&quot;]') : null;
            if (el) { el.classList.add('tour-on'); el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); this.lit = el; }
        },
        go(n) { this.i = n; this.show(); },
    }" x-init="show()" x-show="open" role="dialog" aria-modal="false" data-tour-card="{{ $name }}">
    <p class="soft text-xs" x-text="(i + 1) + ' / ' + steps.length"></p>
    <h2 class="mb-1.5 text-lg font-extrabold" x-text="steps[i].title"></h2>
    <p class="mb-2.5" x-text="steps[i].text"></p>
    <form method="POST" action="{{ url("/help/tours/{$name}/done") }}" class="flex items-center gap-2" x-on:submit="lit && lit.classList.remove('tour-on')">
        @csrf
        <button class="soft cursor-pointer px-2">{{ $words['tour_skip'] }}</button>
        <span class="flex-1"></span>
        <button type="button" class="btn" x-show="i > 0" x-on:click="go(i - 1)">{{ $words['tour_back'] }}</button>
        <button type="button" class="btn btn-main" x-show="i < steps.length - 1" x-on:click="go(i + 1)">{{ $words['tour_next'] }}</button>
        <button class="btn btn-main" x-show="i === steps.length - 1" x-cloak>{{ $words['tour_done'] }}</button>
    </form>
</div>
