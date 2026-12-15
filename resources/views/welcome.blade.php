@php
    // The front door shows the product itself (15 Dec 2026): real screens of a year beside the words that
    // explain them, and the four roles as seats around one table. The screens are 2027's first three steps,
    // so none of them names a future; the later steps show the futures' names and stay off this page. Every word comes from the content pack:
    // the welcome block, the opening's year and its six things, and the four cards' titles.
    $common = app(\App\Ashby\Content\ContentPack::class)->file('common');
    $cards = app(\App\Ashby\Content\ContentPack::class)->file('cards');
    $w = $common['welcome'];
    $o = $common['opening'];
    $signedIn = auth()->check();
    $go = $signedIn ? route('dashboard') : route('login');
    $goLabel = $signedIn ? $w['go_on'] : $w['sign_in'];
    // Steps 1 to 3 have a real screen; steps 4 and 5 show the futures' names, so they are words only.
    $shots = ['/landing/step-1.png', '/landing/step-2.png', '/landing/step-3.png'];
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

    <section class="overflow-hidden bg-brand-deep text-white" data-test="landing-hero">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 pt-14 pb-0 sm:pt-20 lg:grid-cols-[1fr_1.15fr] lg:pb-20">
            <div class="flex flex-col gap-6">
                <p class="flex items-center gap-3 text-sm font-semibold tracking-wide text-accent uppercase">
                    <span class="h-1 w-10 rounded-full bg-accent" aria-hidden="true"></span>{{ $w['tagline'] }}
                </p>
                <h1 class="text-4xl leading-[1.08] font-bold tracking-tight sm:text-5xl">{{ $w['headline'] }}</h1>
                <p class="text-lg leading-relaxed text-white/80">{{ $w['lead'] }}</p>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
                    <a href="{{ $go }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-lg bg-accent px-7 text-[17px] font-bold text-brand-deep no-underline transition hover:brightness-95" data-test="{{ $signedIn ? 'landing-go-on' : 'landing-sign-in' }}">{{ $goLabel }} {!! $arrow !!}</a>
                    @unless ($signedIn)
                        <p class="max-w-xs text-sm text-white/70" data-test="landing-have-link">{{ $w['have_link'] }}</p>
                    @endunless
                </div>
            </div>
            {{-- The strategy meeting of 2027, as a participant sees it: the firm's dials, three colleagues and a document to check. --}}
            <figure class="relative lg:-mr-24" data-test="landing-shot">
                <div class="overflow-hidden rounded-t-xl border border-white/15 bg-white shadow-2xl lg:rounded-xl">
                    <div class="flex items-center gap-1.5 border-b border-slate-200 bg-slate-100 px-3 py-2" aria-hidden="true">
                        <span class="size-2.5 rounded-full bg-slate-300"></span><span class="size-2.5 rounded-full bg-slate-300"></span><span class="size-2.5 rounded-full bg-slate-300"></span>
                    </div>
                    <img src="{{ $shots[1] }}" alt="{{ $o['each'][1] }}" class="block w-full" width="1280" height="800">
                </div>
            </figure>
        </div>
    </section>

    <main data-test="landing">
        <section class="bg-ground" data-test="landing-job">
            <div class="mx-auto grid max-w-6xl gap-x-14 gap-y-6 px-5 py-14 sm:py-16 lg:grid-cols-[1fr_1.6fr]">
                <h2 class="text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[34px] sm:leading-[1.15]">
                    <span class="mb-4 block h-1 w-12 rounded-full bg-accent" aria-hidden="true"></span>{{ $o['job_title'] }}
                </h2>
                <p class="text-lg leading-relaxed text-slate-700">{{ $o['job'] }}</p>
            </div>
        </section>

        <section id="each" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col gap-12 px-5 py-14 sm:py-20" data-test="landing-steps">
            <h2 class="text-center text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[34px]">{{ $o['each_title'] }}</h2>
            @foreach (array_slice($o['each'], 0, 3) as $i => $step)
                <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-14" data-test="landing-step">
                    <div @class(['flex flex-col gap-4', 'lg:order-2' => $i % 2 === 1])>
                        <span class="flex size-11 items-center justify-center rounded-full bg-brand text-lg font-bold text-white">{{ $i + 1 }}</span>
                        <p class="text-xl leading-snug font-semibold text-brand">{{ $step }}</p>
                    </div>
                    <img src="{{ $shots[$i] }}" alt="" loading="lazy" class="w-full rounded-xl border border-slate-200 shadow-[0_24px_60px_-30px_rgba(0,0,0,.35)]" width="1280" height="800">
                </div>
            @endforeach
            <div class="grid gap-5 md:grid-cols-2">
                @foreach (array_slice($o['each'], 3, null, true) as $i => $step)
                    <div class="flex gap-4 rounded-xl border border-slate-200 bg-ground p-6" data-test="landing-step">
                        <span class="{{ $loop->last ? 'bg-accent text-brand-deep' : 'bg-brand text-white' }} flex size-11 shrink-0 items-center justify-center rounded-full text-lg font-bold">{{ $i + 1 }}</span>
                        <p class="text-lg leading-snug font-semibold text-brand">{{ $step }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section id="why" class="scroll-mt-20 bg-brand text-white" data-test="landing-why">
            <div class="mx-auto grid max-w-6xl gap-x-14 gap-y-8 px-5 py-14 sm:py-16 lg:grid-cols-[1fr_2fr]">
                <h2 class="text-2xl leading-tight font-bold tracking-tight sm:text-[32px] sm:leading-[1.15]">{{ $w['why_title'] }}</h2>
                <ol class="grid gap-x-10 sm:grid-cols-2">
                    @foreach ($o['why'] as $i => $thing)
                        <li class="flex gap-4 border-t border-white/20 py-5" data-test="landing-why-item">
                            <span class="text-3xl leading-none font-bold text-accent tabular-nums" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            <p class="text-[15px] leading-snug font-medium text-white/90">{{ $thing }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- The four roles as seats around one table, with the firm in the middle. --}}
        <section id="roles" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col items-center gap-10 px-5 py-14 sm:py-20" data-test="landing-roles">
            <h2 class="max-w-3xl text-center text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[34px]">{{ $w['roles_title'] }}</h2>
            <div class="relative grid w-full max-w-4xl gap-4 md:grid-cols-[1fr_auto_1fr] md:grid-rows-[auto_auto_auto] md:items-center">
                <div class="hidden md:col-start-2 md:row-start-2 md:flex md:size-56 md:items-center md:justify-center md:rounded-full md:border-8 md:border-ground md:bg-brand md:p-6 md:text-center md:shadow-inner" aria-hidden="true">
                    <span class="flex flex-col items-center gap-2 text-white">
                        <img src="/flexee-mark-white.svg" alt="" class="size-10">
                        <b class="text-lg">{{ $common['company'] }}</b>
                    </span>
                </div>
                @php($place = ['md:col-start-2 md:row-start-1', 'md:col-start-1 md:row-start-2', 'md:col-start-3 md:row-start-2', 'md:col-start-2 md:row-start-3'])
                @foreach ($roles as $i => $role)
                    <div class="{{ $place[$i] }} flex items-start gap-4 rounded-xl border {{ $i === 0 ? 'border-brand bg-brand text-white' : 'border-slate-300 bg-white' }} p-5 shadow-sm md:max-w-xs md:justify-self-center" data-test="landing-role">
                        <span class="{{ $i === 0 ? 'bg-accent text-brand-deep' : 'bg-ground text-brand' }} flex size-11 shrink-0 items-center justify-center rounded-lg">{!! $icon($roleIcons[$role['key']], 'size-5') !!}</span>
                        <span class="flex flex-col gap-1">
                            <h3 class="text-base font-bold {{ $i === 0 ? 'text-white' : 'text-brand' }}">{{ $role['name'] }}</h3>
                            <p class="text-sm leading-relaxed {{ $i === 0 ? 'text-white/80' : 'text-slate-600' }}">{{ $role['what'] }}</p>
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="bg-ground">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-10 gap-y-6 px-5 py-12 sm:py-14">
                <h2 class="flex-[1_1_480px] text-2xl leading-tight font-bold tracking-tight text-brand sm:text-[28px] sm:leading-[1.25]" data-test="landing-closing">{{ $w['closing'] }}</h2>
                <a href="{{ $go }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-lg bg-brand px-8 text-lg font-bold text-white no-underline transition hover:bg-brand-deep">{{ $goLabel }} {!! $arrow !!}</a>
            </div>
        </section>
    </main>

    <footer class="bg-brand-deep text-white/70">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-7 text-sm">
            <span class="flex items-center gap-3"><img src="/flexee-mark-white.svg" alt="" class="size-7">{{ $common['product'] }}</span>
            <span>{{ $common['company'] }}</span>
        </div>
    </footer>
</body>
</html>
