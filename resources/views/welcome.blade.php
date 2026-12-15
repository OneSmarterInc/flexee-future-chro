@php
    // The front door, in the portal's colours and type but laid out for Ashby Calder (December 2026): a light
    // first screen with the nine years, the year's five steps as one line, and the team drawn as it sits. Every word comes from the content pack:
    // the welcome block, the opening's year and its six things, and the four cards' titles.
    $common = app(\App\Ashby\Content\ContentPack::class)->file('common');
    $cards = app(\App\Ashby\Content\ContentPack::class)->file('cards');
    $w = $common['welcome'];
    $o = $common['opening'];
    $signedIn = auth()->check();
    $go = $signedIn ? route('dashboard') : route('login');
    $goLabel = $signedIn ? $w['go_on'] : $w['sign_in'];
    $years = range(2027, 2035);
    $arrow = '<svg aria-hidden="true" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>';
    $icon = fn (string $paths, string $class = 'size-6') => '<svg aria-hidden="true" class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.$paths.'</svg>';
    // One drawing for each role. They carry no words.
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
    <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-x-8 px-5 py-3">
            <a href="/" class="flex items-center gap-3 text-brand no-underline hover:opacity-90" data-test="brand">
                <img src="/flexee-mark-blue.svg" alt="" class="size-9 shrink-0">
                <span class="flex flex-col leading-tight">
                    <b class="text-[15px]" data-test="product">{{ $common['product'] }}</b>
                    <small class="text-xs text-slate-500">{{ $common['company'] }}</small>
                </span>
            </a>
            <nav aria-label="{{ $common['product'] }}" class="ml-auto hidden gap-1 md:flex">
                @foreach ($w['nav'] as $anchor => $label)
                    <a href="#{{ $anchor }}" class="rounded-md px-3 py-2.5 text-sm font-medium text-slate-600 no-underline hover:bg-ground hover:text-brand">{{ $label }}</a>
                @endforeach
            </nav>
            <a href="{{ $go }}" class="ml-auto inline-flex min-h-11 items-center rounded-lg bg-brand px-5 text-sm font-bold text-white no-underline hover:bg-brand-deep md:ml-0">{{ $goLabel }}</a>
        </div>
    </header>

    <section class="bg-ground" data-test="landing-hero">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 py-14 sm:py-20 lg:grid-cols-[1.35fr_1fr]">
            <div class="flex flex-col gap-6">
                <p class="flex items-center gap-3 text-sm font-semibold tracking-wide text-brand uppercase">
                    <span class="h-1 w-10 rounded-full bg-accent" aria-hidden="true"></span>{{ $w['tagline'] }}
                </p>
                <h1 class="text-4xl leading-[1.08] font-bold tracking-tight text-brand sm:text-5xl lg:text-[54px]">{{ $w['headline'] }}</h1>
                <p class="max-w-2xl text-lg leading-relaxed text-slate-700">{{ $w['lead'] }}</p>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
                    <a href="{{ $go }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-lg bg-brand px-7 text-[17px] font-bold text-white no-underline transition hover:bg-brand-deep" data-test="{{ $signedIn ? 'landing-go-on' : 'landing-sign-in' }}">{{ $goLabel }} {!! $arrow !!}</a>
                    @unless ($signedIn)
                        <p class="max-w-xs text-sm text-slate-600" data-test="landing-have-link">{{ $w['have_link'] }}</p>
                    @endunless
                </div>
            </div>

            {{-- The nine years as a column, the first one lit, and three paths leaving the last: no words, no names. --}}
            <div class="relative mx-auto w-full max-w-sm" aria-hidden="true" data-test="landing-drawing">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_24px_60px_-30px_rgba(15,77,74,.45)]">
                    <ol class="relative flex flex-col gap-2.5 border-l-2 border-slate-200 pl-6">
                        @foreach ($years as $year)
                            <li class="relative flex items-center gap-4">
                                <span class="{{ $loop->first ? 'bg-accent ring-4 ring-accent/25' : 'bg-white border-2 border-slate-300' }} absolute -left-[31px] size-3.5 rounded-full"></span>
                                <span class="{{ $loop->first ? 'text-brand' : 'text-slate-400' }} w-12 text-sm font-bold tabular-nums">{{ $year }}</span>
                                <span class="{{ $loop->first ? 'bg-brand' : 'bg-slate-200' }} h-2 rounded-full" style="width: {{ 40 + (($loop->index * 37) % 50) }}%"></span>
                            </li>
                        @endforeach
                    </ol>
                    <svg class="mt-3 ml-[3px] h-16 w-full text-brand" viewBox="0 0 200 60" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 2 C 4 30, 40 30, 190 8" stroke-opacity=".9"/>
                        <path d="M4 2 C 4 34, 60 34, 190 32" stroke-opacity=".55" stroke-dasharray="5 5"/>
                        <path d="M4 2 C 4 40, 50 50, 190 56" stroke-opacity=".3"/>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <main data-test="landing">
        <section class="bg-brand-deep text-white" data-test="landing-job">
            <div class="mx-auto grid max-w-6xl gap-x-14 gap-y-6 px-5 py-14 sm:py-16 lg:grid-cols-[1fr_1.6fr]">
                <h2 class="text-2xl leading-tight font-bold tracking-tight sm:text-[34px] sm:leading-[1.15]">
                    <span class="mb-4 block h-1 w-12 rounded-full bg-accent" aria-hidden="true"></span>{{ $o['job_title'] }}
                </h2>
                <p class="text-lg leading-relaxed text-slate-200">{{ $o['job'] }}</p>
            </div>
        </section>

        <section id="each" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col gap-10 px-5 py-14 sm:py-16" data-test="landing-steps">
            <h2 class="text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[32px]">{{ $o['each_title'] }}</h2>
            <ol class="relative grid gap-8 lg:grid-cols-5 lg:gap-6">
                <span class="absolute top-5 right-[10%] left-[10%] hidden h-0.5 bg-slate-200 lg:block" aria-hidden="true"></span>
                @foreach ($o['each'] as $step)
                    <li class="relative flex gap-4 lg:flex-col lg:items-center lg:text-center" data-test="landing-step">
                        <span class="{{ $loop->last ? 'bg-accent text-brand' : 'bg-brand text-white' }} relative flex size-10 shrink-0 items-center justify-center rounded-full font-bold ring-8 ring-white">{{ $loop->iteration }}</span>
                        <p class="text-[15px] leading-relaxed text-slate-700">{{ $step }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section id="why" class="scroll-mt-20 border-y border-slate-200 bg-ground" data-test="landing-why">
            <div class="mx-auto grid max-w-6xl gap-x-14 gap-y-8 px-5 py-14 sm:py-16 lg:grid-cols-[1fr_2fr]">
                <h2 class="text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[32px] sm:leading-[1.15] lg:sticky lg:top-24 lg:self-start">{{ $w['why_title'] }}</h2>
                <ol class="grid gap-x-10 sm:grid-cols-2">
                    @foreach ($o['why'] as $i => $thing)
                        <li class="flex gap-4 border-t border-slate-300 py-5" data-test="landing-why-item">
                            <span class="text-3xl leading-none font-bold text-accent tabular-nums" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            <p class="text-[15px] leading-snug font-medium text-brand">{{ $thing }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- The team drawn as it sits: the Chief HR Officer, and the three heads beside them. --}}
        <section id="roles" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col items-center gap-10 px-5 py-14 sm:py-16" data-test="landing-roles">
            <h2 class="max-w-3xl text-center text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[32px]">{{ $w['roles_title'] }}</h2>
            <div class="flex w-full flex-col items-center">
                @php($lead = $roles[0])
                <div class="flex w-full max-w-sm items-start gap-4 rounded-xl bg-brand p-5 text-white shadow-lg" data-test="landing-role">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-accent text-brand">{!! $icon($roleIcons[$lead['key']], 'size-5') !!}</span>
                    <span class="flex flex-col gap-1">
                        <h3 class="text-lg font-bold">{{ $lead['name'] }}</h3>
                        <p class="text-sm leading-relaxed text-slate-200">{{ $lead['what'] }}</p>
                    </span>
                </div>
                <span class="h-8 w-0.5 bg-slate-300" aria-hidden="true"></span>
                <span class="hidden h-0.5 w-2/3 bg-slate-300 md:block" aria-hidden="true"></span>
                <ul class="grid w-full gap-4 md:grid-cols-3">
                    @foreach (array_slice($roles, 1) as $role)
                        <li class="relative flex flex-col gap-2 rounded-xl border border-slate-300 bg-white p-5 md:mt-6 md:before:absolute md:before:-top-6 md:before:left-1/2 md:before:h-6 md:before:w-0.5 md:before:bg-slate-300" data-test="landing-role">
                            <span class="flex size-10 items-center justify-center rounded-lg bg-ground text-brand">{!! $icon($roleIcons[$role['key']], 'size-5') !!}</span>
                            <h3 class="mt-1 text-base font-bold text-brand">{{ $role['name'] }}</h3>
                            <p class="text-sm leading-relaxed text-slate-700">{{ $role['what'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="border-t-4 border-accent bg-brand text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-10 gap-y-6 px-5 py-12 sm:py-14">
                <h2 class="flex-[1_1_480px] text-2xl leading-tight font-bold tracking-tight sm:text-[28px] sm:leading-[1.25]" data-test="landing-closing">{{ $w['closing'] }}</h2>
                <a href="{{ $go }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-lg bg-accent px-8 text-lg font-bold text-brand no-underline transition hover:brightness-95">{{ $goLabel }} {!! $arrow !!}</a>
            </div>
        </section>
    </main>

    <footer class="bg-brand-deep text-slate-300">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-7 text-sm">
            <span class="flex items-center gap-3"><img src="/flexee-mark-white.svg" alt="" class="size-7">{{ $common['product'] }}</span>
            <span>{{ $common['company'] }}</span>
        </div>
    </footer>
</body>
</html>
