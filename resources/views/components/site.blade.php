@props(['title', 'sub' => null, 'narrow' => false, 'plain' => false, 'here' => null, 'crumb' => null])
@php
    $pack = app(\App\Ashby\Content\ContentPack::class);
    $common = $pack->file('common');
    $me = auth()->user();
    $staffBar = (bool) ($me?->isFaculty() || $me?->isAdmin());
    $barSection = request()->route('section');
    $barSection = $barSection instanceof \App\Models\Section ? $barSection->id : (is_numeric($barSection) ? (int) $barSection : null);
    $frame = app(\App\Ashby\Portal\Frame::class);
    // The signed-in frame (dark menu, white top bar) for every page but the printed ones; guests get the public header.
    $portal = $me !== null && ! $plain;
    $P = $staffBar ? $pack->file('faculty')['portal'] : $common['portal'];
    $home = $staffBar ? ($me?->isAdmin() ? '/admin/dashboard' : '/faculty/dashboard') : '/home';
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
<body @class(['site font-sans antialiased', 'portal-body' => $portal])>
    @if ($portal)
        {{-- The frame every signed-in page sits in: the menu down the left, a white bar with where you are, search and
             your account, and the page on a pale grey ground. --}}
        <div class="portal" x-data="{ menu: false }">
            <aside class="portal-side" data-tour="menu" data-test="portal-nav" x-bind:class="menu ? 'max-md:block' : 'max-md:hidden'">
                <a href="{{ $home }}" class="portal-brand" data-test="brand">
                    <img src="/flexee-mark-white.svg" alt="" class="size-8 shrink-0">
                    <span class="truncate">{{ $common['product'] }}</span>
                </a>
                @if ($staffBar)
                    <x-staff-menu :section-id="$barSection" />
                @else
                    <x-participant-menu :here="$here ?? ''">{{ $menu ?? '' }}</x-participant-menu>
                @endif
            </aside>
            <div class="portal-main">
                <header class="site-header portal-top">
                    <button type="button" class="btn md:hidden" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" data-test="menu-toggle">{{ $staffBar ? $pack->file('faculty')['nav']['menu'] : $common['portal']['menu'] }}</button>
                    <p class="portal-crumb" data-test="crumb">
                        @php($crumbText = $crumb ?? ($sub !== null && $sub !== $common['company'] ? $sub : $title))
                        @if ($crumbText === $P['crumb_home'])
                            <strong class="font-semibold text-brand">{{ $crumbText }}</strong>
                        @else
                            <a href="{{ $home }}">{{ $P['crumb_home'] }}</a>
                            <span aria-hidden="true" class="mx-1">/</span>
                            <strong class="font-semibold text-brand">{{ $crumbText }}</strong>
                        @endif
                    </p>
                    {{ $bar ?? '' }}
                    <div @class(['flex items-center gap-2.5', 'ml-auto' => ! isset($bar)])>
                        @if ($staffBar)
                            <livewire:ashby.staff-bar :section-id="$frame->sectionId ?? $barSection" />
                        @endif
                        <x-portal-account :role="$staffBar ? $P['account']['roles'][$me->isAdmin() ? 'admin' : 'faculty'] : $P['account']['role']" :words="$P['account']" />
                    </div>
                    {{ $nav ?? '' }}
                </header>
                @php($stripId = $staffBar ? ($frame->sectionId ?? $barSection) : null)
                @php($stripSection = $stripId === null ? null : \App\Models\Section::query()->find($stripId))
                @if ($stripSection !== null && $stripSection->isStaff($me))
                    @include('components.class-strip', ['strip' => app(\App\Ashby\Portal\ClassStrip::class)->for($stripSection), 'S' => $P['strip']])
                @endif
                <main class="w-full {{ $narrow ? 'site-narrow' : 'site-main' }}">
                    {{ $slot }}
                </main>
            </div>
        </div>
    @else
        <header class="site-header">
            <a href="/" class="flex items-center gap-2.5 no-underline" aria-label="{{ $common['product'] }}">
                <img src="/flexee-mark-blue.svg" alt="" class="size-8">
                <span class="font-semibold text-brand">{{ $common['product'] }}</span>
            </a>
            @if ($sub)
                <span class="soft hidden text-[13px] sm:inline">{{ $sub }}</span>
            @endif
            {{ $bar ?? '' }}
            @auth
                <form method="POST" action="{{ route('logout') }}" @class(['ml-auto' => ! isset($bar)])>
                    @csrf
                    <button class="soft cursor-pointer text-sm">{{ $common['sign_out'] }}</button>
                </form>
            @endauth
            {{ $nav ?? '' }}
        </header>
        <main class="{{ $narrow ? 'site-narrow' : 'site-main' }}">
            {{ $slot }}
        </main>
    @endif
    @if ($staffBar && $barSection)
        @php($askRoute = request()->route()?->getName())
        @php($askTeam = request()->route('team'))
        <livewire:ashby.ask-panel :section-id="$barSection" :page="match ($askRoute) { 'faculty.setup' => 'setup', 'faculty.board' => 'run', 'faculty.after' => 'after', 'faculty.replay' => 'replay', 'faculty.team' => 'team', default => 'start' }" :team-id="$askTeam instanceof \App\Models\Team ? $askTeam->id : null" />
    @endif
    <div x-data="{ on: false }" x-on:ashby-offline.window="on = $event.detail" x-show="on" x-cloak data-test="reconnecting"
        class="soft fixed right-3 bottom-3 rounded border border-[#e3e6ea] bg-white px-3 py-1.5 text-[13px] shadow">{{ $common['reconnecting'] }}</div>
    @livewireScripts
    <script>
        // A background refresh that fails keeps the page as it is and tries again on the next beat.
        // The full-screen error stays for something the person clicked.
        document.addEventListener('livewire:init', () => {
            window.Livewire.interceptRequest(({ request, onError, onFailure, onSuccess }) => {
                let background = false;
                try {
                    const body = JSON.parse(request.options.body);
                    background = (body.components || []).every((c) => (c.calls || []).every((k) => k.method === '$refresh'));
                } catch (e) { background = false; }
                const tell = (on) => window.dispatchEvent(new CustomEvent('ashby-offline', { detail: on }));
                onSuccess(() => tell(false));
                onFailure(() => { if (background) tell(true); });
                onError(({ response, preventDefault }) => {
                    if (background && [419, 500, 502, 503, 504].includes(response.status)) {
                        preventDefault();
                        tell(true);
                    }
                });
            });
        });
    </script>
</body>
</html>
