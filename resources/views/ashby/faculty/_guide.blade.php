@php
    $PH = $words['faculty']['page_help'];
    $H = $PH['pages'][$key] ?? null;
    $G = $PH['guide'];
@endphp
@if ($H && ! empty($H['steps']))
    {{-- The page guide: what the page is for, how to use it, what it lets you do and what to check. It stays open until hidden, and remembers that per page. --}}
    <section class="guide" data-test="page-guide" x-data="{ open: localStorage.getItem('chro-guide-{{ $key }}') !== 'hidden' }" x-init="$watch('open', v => localStorage.setItem('chro-guide-{{ $key }}', v ? 'shown' : 'hidden'))">
        <div class="flex flex-wrap items-start gap-3">
            <svg class="mt-0.5 size-5 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            <div class="min-w-0 flex-1">
                <p class="guide-label">{{ $G['title'] }}</p>
                <p class="font-medium">{{ $H['purpose'] }}</p>
            </div>
            <button type="button" class="btn" x-on:click="open = ! open" x-bind:aria-expanded="open" x-text="open ? @js($G['hide']) : @js($G['show'])">{{ $G['hide'] }}</button>
        </div>
        <div class="guide-body" x-show="open" x-collapse>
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
            <div>
                @if (! empty($H['columns']))
                    <h2 class="guide-head">{{ $PH['parts']['columns'] }}</h2>
                    <ul class="guide-list mb-3">
                        @foreach ($H['columns'] as $line)
                            <li><b>{{ $line['name'] }}</b> {{ $line['text'] }}</li>
                        @endforeach
                    </ul>
                @endif
                <h2 class="guide-head">{{ $PH['parts']['check'] }}</h2>
                <ul class="guide-list guide-check">
                    @foreach ($H['check'] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endif
