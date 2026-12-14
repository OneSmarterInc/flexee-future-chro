@php
    // The front door, drawn as the Marketing Strategy portal's (December 2026). Every word comes from the content pack:
    // the welcome block, the opening's year and its six things, and the four cards' titles.
    $common = app(\App\Ashby\Content\ContentPack::class)->file('common');
    $cards = app(\App\Ashby\Content\ContentPack::class)->file('cards');
    $w = $common['welcome'];
    $o = $common['opening'];
    $signedIn = auth()->check();
    $go = $signedIn ? route('dashboard') : route('login');
    $goLabel = $signedIn ? $w['go_on'] : $w['sign_in'];
    $dots = 'background-image: radial-gradient(rgba(255,255,255,.09) 1px, transparent 1px); background-size: 22px 22px;';
    $arrow = '<svg aria-hidden="true" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>';
    $icon = fn (string $paths, string $class = 'size-6') => '<svg aria-hidden="true" class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.$paths.'</svg>';
    // One drawing for each of the six things and each role, in the pack's order. They carry no words.
    $whyIcons = [
        '<path d="M4 19V5M4 19h16"/><path d="M8 15l4-4 3 3 5-6"/>',
        '<path d="M4 6h16M4 12h8M4 18h6"/><circle cx="17" cy="16" r="3"/><path d="M19.5 18.5L22 21"/>',
        '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
        '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        '<path d="M12 21s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.5-7 10-7 10z"/>',
        '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
    ];
    $roleIcons = [
        'chro' => '<path d="M12 2l8.5 5v10L12 22l-8.5-5V7L12 2z"/><circle cx="12" cy="12" r="3"/>',
        'talent' => '<circle cx="8" cy="9" r="3"/><circle cx="17" cy="10" r="2.5"/><path d="M2.5 19c.6-3 2.8-4.5 5.5-4.5s4.9 1.5 5.5 4.5M14.5 15c2.4-.3 4.5 1 5.5 3.5"/>',
        'learning' => '<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H11v17H5.5A2.5 2.5 0 0 0 3 22.5v-17zM21 5.5A2.5 2.5 0 0 0 18.5 3H13v17h5.5a2.5 2.5 0 0 1 2.5 2.5v-17z"/>',
        'governance' => '<path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 13l9 5 9-5"/>',
    ];
    // "Head of Talent: who joins and who leaves" becomes the role and what it decides.
    $roles = collect(['chro', 'talent', 'learning', 'governance'])->map(function (string $seat) use ($cards, $common): array {
        $parts = explode(':', (string) $cards[$seat]['title'], 2);

        return ['key' => $seat, 'name' => $common['seats'][$seat], 'what' => ucfirst(trim($parts[1] ?? ''))];
    })->all();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $common['product'] }}</title>
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-white font-inter text-slate-900 antialiased">
    <section class="relative overflow-hidden bg-navy text-white" style="{{ $dots }}" data-test="landing-hero">
        <div class="pointer-events-none absolute -top-44 -right-44 size-[620px] rounded-full border border-gold/35" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -top-16 -right-16 size-[380px] rounded-full border border-gold/20" aria-hidden="true"></div>

        <header class="relative mx-auto max-w-6xl px-5 pt-5">
            <div class="flex flex-wrap items-center gap-x-7 gap-y-3 rounded-2xl border border-white/15 bg-white/[0.07] py-2.5 pr-3 pl-4">
                <a href="/" class="flex items-center gap-3 text-white no-underline hover:opacity-90" data-test="brand">
                    <img src="/flexee-mark-white.svg" alt="" class="size-10 shrink-0">
                    <span class="flex flex-col leading-tight">
                        <b class="text-base" data-test="product">{{ $common['product'] }}</b>
                        <small class="text-xs text-slate-300">{{ $common['company'] }}</small>
                    </span>
                </a>
                <nav aria-label="{{ $common['product'] }}" class="hidden flex-1 flex-wrap justify-center gap-1 md:flex">
                    @foreach ($w['nav'] as $anchor => $label)
                        <a href="#{{ $anchor }}" class="rounded-lg px-3.5 py-3 text-sm font-medium text-slate-200 no-underline hover:bg-white/10 hover:text-white">{{ $label }}</a>
                    @endforeach
                </nav>
                <a href="{{ $go }}" class="ml-auto inline-flex min-h-11 items-center rounded-xl bg-white px-5 text-[15px] font-bold text-navy no-underline transition hover:-translate-y-0.5 motion-reduce:transition-none md:ml-0">{{ $goLabel }}</a>
            </div>
        </header>

        <div class="relative mx-auto flex max-w-6xl flex-wrap items-center gap-12 px-5 pt-12 pb-16 sm:pt-14">
            <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-6">
                <p class="inline-flex items-center gap-2.5 self-start rounded-full border border-gold/55 px-3.5 py-2 text-[13px] font-semibold text-gold">
                    <span class="size-2 rounded-full bg-gold" aria-hidden="true"></span>{{ $w['tagline'] }}
                </p>
                <h1 class="text-4xl leading-[1.06] font-bold tracking-tight sm:text-5xl lg:text-[56px]">{{ $w['headline'] }}</h1>
                <p class="max-w-2xl text-lg leading-relaxed text-slate-200">{{ $w['lead'] }}</p>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-4">
                    <a href="{{ $go }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-xl bg-gold px-7 text-[17px] font-bold text-navy no-underline transition hover:-translate-y-0.5 motion-reduce:transition-none" data-test="{{ $signedIn ? 'landing-go-on' : 'landing-sign-in' }}">{{ $goLabel }} {!! $arrow !!}</a>
                    <a href="#each" class="inline-flex min-h-14 items-center rounded-xl border border-white/35 px-5 text-base font-semibold text-white no-underline hover:bg-white/10">{{ $w['nav']['each'] }}</a>
                </div>
                @unless ($signedIn)
                    <p class="text-sm text-slate-300" data-test="landing-have-link">{{ $w['have_link'] }}</p>
                @endunless
            </div>

            <div id="each" class="min-w-0 flex-[1_1_380px] scroll-mt-6" data-test="landing-steps">
                <div class="flex flex-col gap-5 rounded-2xl bg-white p-7 text-slate-900 shadow-2xl lg:-rotate-1">
                    <h2 class="text-sm font-bold tracking-wider text-navy uppercase">{{ $o['each_title'] }}</h2>
                    <ol class="flex flex-col gap-4">
                        @foreach ($o['each'] as $step)
                            <li class="flex gap-4" data-test="landing-step">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full font-bold {{ $loop->last ? 'bg-gold text-navy' : 'bg-navy text-white' }}">{{ $loop->iteration }}</span>
                                <p class="text-[15px] leading-relaxed text-slate-700">{{ $step }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <main data-test="landing">
        <section class="mx-auto grid max-w-6xl items-center gap-x-14 gap-y-8 px-5 py-12 sm:py-14 lg:grid-cols-[1.15fr_1fr]" data-test="landing-job">
            <div class="flex flex-col gap-4">
                <span class="flex size-11 items-center justify-center rounded-xl bg-navy text-gold">{!! $icon($roleIcons['chro']) !!}</span>
                <h2 class="text-2xl leading-tight font-bold tracking-tight text-navy sm:text-[32px] sm:leading-[1.15]">{{ $o['job_title'] }}</h2>
                <p class="border-l-4 border-gold pl-5 text-base leading-relaxed text-slate-700">{{ $o['job'] }}</p>
            </div>
            {{-- A drawing of work split between people and AI. It carries no words and no figures. --}}
            <div class="relative mx-auto w-full max-w-md" aria-hidden="true" data-test="landing-drawing">
                <div class="absolute -top-3 -right-3 size-20 rounded-2xl bg-gold"></div>
                <div class="absolute -bottom-4 -left-4 size-24 rounded-full border border-navy/20"></div>
                <div class="relative flex flex-col gap-2 rounded-2xl bg-navy p-4 shadow-xl" style="{{ $dots }}">
                    @foreach ([[true, 'w-40'], [false, 'w-28'], [true, 'w-36'], [false, 'w-44']] as [$people, $width])
                        <div class="{{ $people ? 'bg-white' : 'bg-white/[0.08]' }} flex items-center gap-3 rounded-xl px-3.5 py-2.5">
                            <span class="{{ $people ? 'bg-navy text-white' : 'bg-white/15 text-white/60' }} flex size-9 shrink-0 items-center justify-center rounded-lg">{!! $icon($people ? $roleIcons['talent'] : '<rect x="5" y="5" width="14" height="14" rx="3"/><path d="M9.5 9.5h5v5h-5z"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>', 'size-5') !!}</span>
                            <span class="flex flex-1 flex-col gap-2">
                                <span class="{{ $people ? 'bg-navy' : 'bg-white/40' }} {{ $width }} h-2.5 max-w-full rounded-full"></span>
                                <span class="{{ $people ? 'bg-slate-300' : 'bg-white/20' }} h-2 w-20 rounded-full"></span>
                            </span>
                            <span class="{{ $people ? 'bg-gold text-navy' : 'border border-white/30 text-white/40' }} flex size-8 shrink-0 items-center justify-center rounded-full">{!! $icon('<path d="M6 12.5l4 4 8-9"/>', 'size-4') !!}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="why" class="scroll-mt-6 bg-ground" data-test="landing-why">
            <div class="mx-auto flex max-w-6xl flex-col gap-6 px-5 py-12 sm:py-14">
                <h2 class="max-w-3xl text-2xl leading-tight font-bold tracking-tight text-navy sm:text-[32px] sm:leading-[1.15]">{{ $w['why_title'] }}</h2>
                <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($o['why'] as $i => $thing)
                        @php($tone = match ($i) { 0 => 'bg-navy text-white', 3 => 'bg-gold text-navy', default => 'border border-slate-300 bg-white text-navy' })
                        <li class="{{ $tone }} flex h-full flex-col gap-3 rounded-2xl p-5 transition duration-200 hover:-translate-y-1 hover:shadow-xl motion-reduce:transition-none" data-test="landing-why-item">
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-2xl leading-none font-bold {{ $i === 0 ? 'text-gold' : '' }}" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                                <span class="{{ $i === 0 ? 'bg-gold text-navy' : ($i === 3 ? 'bg-navy text-gold' : 'bg-[#E8EDF4] text-navy') }} flex size-10 shrink-0 items-center justify-center rounded-xl">{!! $icon($whyIcons[$i] ?? $whyIcons[0], 'size-5') !!}</span>
                            </div>
                            <p class="text-[15px] leading-snug font-semibold">{{ $thing }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="roles" class="mx-auto flex max-w-6xl scroll-mt-6 flex-col gap-6 px-5 py-12 sm:py-14" data-test="landing-roles">
            <h2 class="max-w-3xl text-2xl leading-tight font-bold tracking-tight text-navy sm:text-[32px] sm:leading-[1.15]">{{ $w['roles_title'] }}</h2>
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($roles as $role)
                    <li class="{{ $loop->first ? 'bg-navy text-white' : 'border border-slate-300 bg-white' }} flex flex-col gap-2 rounded-2xl p-5 transition duration-200 hover:-translate-y-1 hover:shadow-xl motion-reduce:transition-none" data-test="landing-role">
                        <span class="{{ $loop->first ? 'bg-gold text-navy' : 'bg-navy text-gold' }} flex size-10 items-center justify-center rounded-xl">{!! $icon($roleIcons[$role['key']], 'size-5') !!}</span>
                        <h3 class="mt-1 text-lg font-bold {{ $loop->first ? 'text-white' : 'text-navy' }}">{{ $role['name'] }}</h3>
                        <p class="text-sm leading-relaxed {{ $loop->first ? 'text-slate-200' : 'text-slate-700' }}">{{ $role['what'] }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="mx-auto max-w-6xl px-5 pb-12 sm:pb-14">
            <div class="flex flex-wrap items-center justify-between gap-x-10 gap-y-6 rounded-[28px] bg-gold px-8 py-12 sm:px-12 sm:py-14">
                <h2 class="flex-[1_1_480px] text-2xl leading-tight font-bold tracking-tight text-navy sm:text-[30px] sm:leading-[1.2]" data-test="landing-closing">{{ $w['closing'] }}</h2>
                <a href="{{ $go }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-xl bg-navy px-8 text-lg font-bold text-white no-underline transition hover:-translate-y-0.5 motion-reduce:transition-none">{{ $goLabel }} {!! $arrow !!}</a>
            </div>
        </section>
    </main>

    <footer class="bg-navy-deep text-slate-300">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-7 text-sm">
            <span class="flex items-center gap-3"><img src="/flexee-mark-white.svg" alt="" class="size-7">{{ $common['product'] }}</span>
            <span>{{ $common['company'] }}</span>
        </div>
    </footer>
</body>
</html>
