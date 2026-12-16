@php
    $PH = $words['faculty']['page_help'];
    $H = $PH['pages'][$key] ?? null;
    $G = $PH['guide'];
@endphp
@if ($H && ! empty($H['steps']))
    {{-- The page guide: a button beside the title opens a side panel with what the page is for, how to use it, what it lets you do and what to check. Closed by default, so the page keeps its space. --}}
    <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" data-test="page-guide">
        <button type="button" class="btn gap-1.5" x-on:click="open = true" x-bind:aria-expanded="open" aria-controls="page-guide-{{ $key }}" data-test="page-guide-open">
            <svg class="size-4 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            {{ $G['title'] }}
        </button>
        <div class="guide-shade" x-show="open" x-cloak x-transition.opacity x-on:click="open = false" aria-hidden="true"></div>
        <aside id="page-guide-{{ $key }}" class="guide-panel" x-show="open" x-cloak
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
            role="dialog" aria-modal="false" aria-label="{{ $G['title'] }}" x-trap.noscroll="open">
            <div class="guide-panel-head">
                <p class="guide-label">{{ $G['title'] }}</p>
                <button type="button" class="soft cursor-pointer text-xl leading-none" x-on:click="open = false" aria-label="{{ $PH['close'] }}">×</button>
            </div>
            <div class="guide-panel-body">
                <p class="font-medium">{{ $H['purpose'] }}</p>
                <div>
                    <h2 class="guide-head">{{ $G['how'] }}</h2>
                    <ol class="guide-steps">
                        @foreach ($H['steps'] as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ol>
                </div>
                <div>
                    <h2 class="guide-head">{{ $G['can'] }}</h2>
                    <ul class="guide-list">
                        @foreach ($H['buttons'] as $line)
                            <li><b>{{ $line['name'] }}</b> {{ $line['text'] }}</li>
                        @endforeach
                    </ul>
                </div>
                @if (! empty($H['columns']))
                    <div>
                        <h2 class="guide-head">{{ $PH['parts']['columns'] }}</h2>
                        <ul class="guide-list">
                            @foreach ($H['columns'] as $line)
                                <li><b>{{ $line['name'] }}</b> {{ $line['text'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div>
                    <h2 class="guide-head">{{ $PH['parts']['check'] }}</h2>
                    <ul class="guide-list guide-check">
                        @foreach ($H['check'] as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </aside>
    </div>
@endif
