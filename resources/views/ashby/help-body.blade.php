    <div class="lg:grid lg:grid-cols-[minmax(0,48rem)_12rem] lg:gap-8" x-data="{ q: '' }">
        <div class="max-w-3xl">
        <nav class="mb-4 flex flex-wrap gap-2">
            @if ($isStaff && $audience === 'participant')
                <a href="/faculty/help" class="btn">{{ $W['instructor_title'] }}</a>
            @endif
            @if ($audience === 'instructor')
                <a href="/help" class="btn">{{ $W['participant_title'] }}</a>
            @endif
            <a href="javascript:history.back()" class="btn">{{ $W['back'] }}</a>
        </nav>
        <div class="mb-4 flex flex-wrap gap-2" x-data="{ tour: null }" data-test="tours">
            @foreach ($tours as $t)
                <button type="button" class="btn" x-on:click="tour = null; $nextTick(() => tour = '{{ $t['name'] }}')" data-test="replay-{{ $t['name'] }}">{{ $W['tour_replay'] }}: {{ $t['label'] }}</button>
                <template x-if="tour === '{{ $t['name'] }}'">
                    <div>@include('ashby.tour', ['name' => $t['name'], 'steps' => $t['steps'], 'words' => $W])</div>
                </template>
            @endforeach
        </div>
        <h1 class="mb-3 text-3xl font-extrabold">{{ $heading }}</h1>
        <label class="field mb-4">
            <span class="sr-only">{{ $W['search'] }}</span>
            <input type="search" x-model="q" placeholder="{{ $W['search'] }}">
        </label>
        <nav class="mb-6 flex flex-wrap gap-x-4 gap-y-1 text-sm lg:hidden" aria-label="{{ $W['manual'] }}" x-show="q.trim() === ''">
            @foreach ($sections as $s)
                <a href="#{{ $s['id'] }}" class="underline">{{ $s['title'] }}</a>
            @endforeach
        </nav>
        @foreach ($sections as $s)
            @php($text = mb_strtolower(json_encode([$s['title'], $s['body']], JSON_UNESCAPED_UNICODE)))
            <section id="{{ $s['id'] }}" class="mb-6" data-text="{{ $text }}" x-show="q.trim() === '' || $el.dataset.text.includes(q.trim().toLowerCase())">
                <h2 class="mb-2 text-xl font-bold">{{ $s['title'] }}</h2>
                @foreach ($s['body'] as $item)
                    @if (is_string($item))
                        <p class="mb-2">{{ $item }}</p>
                    @else
                        <h3 class="mt-3 mb-1 font-bold">{{ $item['title'] }}</h3>
                        <ul class="mb-2 list-disc pl-5">
                            @foreach ($item['list'] as $l)
                                <li>{{ $l }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </section>
        @endforeach
        <h2 class="mt-8 mb-2 text-xl font-bold">{{ $W['faq'] }}</h2>
        @foreach ($questions as $x)
            <details id="faq-{{ $loop->iteration }}" class="card" data-text="{{ mb_strtolower($x['q'].' '.$x['a']) }}" x-show="q.trim() === '' || $el.dataset.text.includes(q.trim().toLowerCase())">
                <summary class="cursor-pointer font-semibold">{{ $x['q'] }}</summary>
                <p class="mt-2">{{ $x['a'] }}</p>
            </details>
        @endforeach
        <p class="soft" x-cloak x-show="q.trim() !== '' && [...$root.querySelectorAll('[data-text]')].every(e => !e.dataset.text.includes(q.trim().toLowerCase()))">{{ $W['none'] }}</p>
        <h2 class="mt-8 mb-2 text-xl font-bold">{{ $W['changed'] }}</h2>
        @foreach ($changes as $c)
            <p><b>{{ $c['date'] }}:</b> {{ implode(', ', $c['titles']) }}</p>
        @endforeach
            </div>
        <nav class="hidden self-start text-sm lg:sticky lg:top-20 lg:block lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto" aria-label="{{ $W['manual'] }}" data-test="manual-contents">
            @foreach ($sections as $s)
                <a href="#{{ $s['id'] }}" class="block py-0.5 underline">{{ $s['title'] }}</a>
            @endforeach
        </nav>
    </div>
