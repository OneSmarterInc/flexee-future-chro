{{-- The manual, laid out as a reference document (screen clean-up, 16 Dec 2026): contents on the left that follow
     your place, one white panel per section, its sub-topics side by side, then the questions and what changed. --}}
<div x-data="{ q: '', at: '{{ $sections[0]['id'] ?? '' }}' }"
     x-init="const seen = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) at = e.target.id }), { rootMargin: '-15% 0px -75% 0px' }); $root.querySelectorAll('section[data-manual]').forEach((s) => seen.observe(s))">
    <div class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2">
        <h1 class="mr-auto text-2xl font-bold tracking-tight">{{ $heading }}</h1>
        @if ($isStaff && $audience === 'participant')
            <a href="/faculty/help" class="btn">{{ $W['instructor_title'] }}</a>
        @endif
        @if ($audience === 'instructor')
            <a href="/help" class="btn">{{ $W['participant_title'] }}</a>
        @endif
        <div class="flex flex-wrap gap-2" x-data="{ tour: null }" data-test="tours">
            @foreach ($tours as $t)
                <button type="button" class="btn" x-on:click="tour = null; $nextTick(() => tour = '{{ $t['name'] }}')" data-test="replay-{{ $t['name'] }}">{{ $W['tour_replay'] }}: {{ $t['label'] }}</button>
                <template x-if="tour === '{{ $t['name'] }}'">
                    <div>@include('ashby.tour', ['name' => $t['name'], 'steps' => $t['steps'], 'words' => $W])</div>
                </template>
            @endforeach
        </div>
        <a href="javascript:history.back()" class="btn">{{ $W['back'] }}</a>
    </div>

    <div class="lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-5">
        <aside class="mb-4 lg:sticky lg:top-20 lg:mb-0 lg:self-start">
            <label class="relative mb-3 block">
                <span class="sr-only">{{ $W['search'] }}</span>
                <svg aria-hidden="true" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input type="search" x-model="q" placeholder="{{ $W['search'] }}" class="w-full rounded-md border border-slate-300 bg-white py-2 pr-3 pl-9 text-sm focus:border-brand focus:outline-none">
            </label>
            <nav class="rounded-lg border border-slate-200 bg-white p-2 lg:max-h-[calc(100vh-9rem)] lg:overflow-y-auto" aria-label="{{ $W['manual'] }}" data-test="manual-contents" x-show="q.trim() === ''">
                <p class="px-2 pt-1 pb-1.5 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">{{ $W['manual'] }}</p>
                <ol class="flex flex-col gap-px text-[13px]">
                    @foreach ($sections as $s)
                        <li>
                            <a href="#{{ $s['id'] }}" class="flex items-baseline gap-2 rounded-md px-2 py-1.5 leading-snug text-slate-700 no-underline hover:bg-ground hover:text-brand" x-bind:class="at === '{{ $s['id'] }}' && 'bg-mist font-semibold text-brand'">
                                <span class="w-5 shrink-0 text-right text-[11px] text-slate-400 tabular-nums">{{ $loop->iteration }}</span>{{ $s['title'] }}
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-col gap-4">
            @foreach ($sections as $s)
                @php
                    $text = mb_strtolower(json_encode([$s['title'], $s['body']], JSON_UNESCAPED_UNICODE));
                    $paras = array_values(array_filter($s['body'], 'is_string'));
                    $parts = array_values(array_filter($s['body'], 'is_array'));
                @endphp
                <section id="{{ $s['id'] }}" data-manual class="scroll-mt-20 overflow-hidden rounded-lg border border-slate-200 bg-white" data-text="{{ $text }}" x-show="q.trim() === '' || $el.dataset.text.includes(q.trim().toLowerCase())">
                    <header class="flex items-center gap-3 border-b border-slate-200 bg-[#FAFBFB] px-4 py-2.5">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-bold text-white tabular-nums">{{ $loop->iteration }}</span>
                        <h2 class="text-[17px] font-semibold tracking-tight text-brand">{{ $s['title'] }}</h2>
                    </header>
                    <div class="px-4 py-3.5 text-[14px] leading-relaxed text-slate-700">
                        @foreach ($paras as $p)
                            <p class="mb-2 last:mb-0">{{ $p }}</p>
                        @endforeach
                        @if ($parts !== [])
                            <div @class(['grid gap-3 md:grid-cols-2', '2xl:grid-cols-3' => count($parts) >= 3, 'mt-3' => $paras !== []])>
                                @foreach ($parts as $item)
                                    <div class="rounded-md border border-slate-200 bg-ground/60 px-3.5 py-3">
                                        <h3 class="mb-1.5 text-[12px] font-semibold tracking-wider text-slate-500 uppercase">{{ $item['title'] }}</h3>
                                        <ul class="flex flex-col gap-1.5">
                                            @foreach ($item['list'] as $l)
                                                <li class="flex gap-2.5"><span class="mt-[0.6em] size-1.5 shrink-0 rounded-full bg-accent" aria-hidden="true"></span><span>{{ $l }}</span></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach

            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <header class="border-b border-slate-200 bg-[#FAFBFB] px-4 py-2.5">
                    <h2 class="text-[17px] font-semibold tracking-tight text-brand">{{ $W['faq'] }}</h2>
                </header>
                <div class="divide-y divide-slate-200">
                    @foreach ($questions as $x)
                        <details id="faq-{{ $loop->iteration }}" class="group px-4 py-2.5 text-[14px]" data-text="{{ mb_strtolower($x['q'].' '.$x['a']) }}" x-show="q.trim() === '' || $el.dataset.text.includes(q.trim().toLowerCase())">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-medium text-slate-800">
                                {{ $x['q'] }}
                                <svg aria-hidden="true" class="size-4 shrink-0 text-slate-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
                            </summary>
                            <p class="mt-2 leading-relaxed text-slate-700">{{ $x['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
            <p class="soft" x-cloak x-show="q.trim() !== '' && [...$root.querySelectorAll('[data-text]')].every(e => !e.dataset.text.includes(q.trim().toLowerCase()))">{{ $W['none'] }}</p>

            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <header class="border-b border-slate-200 bg-[#FAFBFB] px-4 py-2.5">
                    <h2 class="text-[17px] font-semibold tracking-tight text-brand">{{ $W['changed'] }}</h2>
                </header>
                <dl class="divide-y divide-slate-200 text-[13.5px]">
                    @foreach ($changes as $c)
                        <div class="grid grid-cols-[7rem_1fr] gap-3 px-4 py-2">
                            <dt class="font-semibold text-slate-800 tabular-nums">{{ $c['date'] }}</dt>
                            <dd class="text-slate-700">{{ implode(', ', $c['titles']) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
</div>
