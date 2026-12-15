@props(['title', 'narrow' => true])
{{-- Every sign-in page, drawn as the Marketing Strategy portal's: what the simulation is, in the front door's own words,
     beside the form. The page's own heading and fields go in the white card. --}}
@php
    $common = app(\App\Ashby\Content\ContentPack::class)->file('common');
    $w = $common['welcome'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ $common['product'] }}</title>
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
    @vite(['resources/css/app.css'])
    @livewireStyles
</head>
<body class="site auth-body min-h-svh font-inter antialiased">
    <div class="flex min-h-svh flex-col bg-ground lg:flex-row">
        <section class="relative flex flex-col gap-10 overflow-hidden bg-brand px-6 py-5 text-white lg:w-[46%] lg:px-14 lg:py-12" style="background-image: radial-gradient(rgba(255,255,255,.09) 1px, transparent 1px); background-size: 22px 22px;" data-test="auth-panel">
            <div class="pointer-events-none absolute -bottom-40 -left-40 hidden size-[520px] rounded-full border border-accent/30 lg:block" aria-hidden="true"></div>
            <a href="/" class="relative flex items-center gap-3 text-white no-underline hover:opacity-90" data-test="brand">
                <img src="/flexee-mark-white.svg" alt="" class="size-10 shrink-0">
                <b class="text-lg">{{ $common['product'] }}</b>
            </a>
            <div class="relative hidden max-w-xl flex-col gap-5 lg:flex">
                <p class="inline-flex items-center gap-2.5 self-start rounded-full border border-accent/55 px-3.5 py-2 text-[13px] font-semibold text-accent">
                    <span class="size-2 rounded-full bg-accent" aria-hidden="true"></span>{{ $w['tagline'] }}
                </p>
                <p class="text-4xl leading-[1.1] font-bold tracking-tight">{{ $w['headline'] }}</p>
            </div>
            <ol class="relative hidden max-w-xl flex-col gap-4 lg:flex">
                @foreach ($common['opening']['each'] as $step)
                    <li class="flex gap-4">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent font-semibold text-brand">{{ $loop->iteration }}</span>
                        <p class="text-[15px] leading-relaxed text-slate-200">{{ $step }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <main class="flex flex-1 items-center justify-center px-6 py-10 sm:py-14">
            <div class="auth-card w-full max-w-md rounded-2xl border border-slate-300 bg-white p-7 shadow-sm sm:p-9">
                {{ $slot }}
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
