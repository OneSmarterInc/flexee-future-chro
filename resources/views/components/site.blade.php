@props(['title', 'sub' => null, 'narrow' => false])
@php($common = app(\App\Ashby\Content\ContentPack::class)->file('common'))
@php($staffBar = (bool) (auth()->user()?->isFaculty() || auth()->user()?->isAdmin()))
@php($barSection = request()->route('section'))
@php($barSection = $barSection instanceof \App\Models\Section ? $barSection->id : (is_numeric($barSection) ? (int) $barSection : null))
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
<body class="site font-sans antialiased">
    <header class="site-header">
        <a href="/" class="site-badge" aria-label="{{ $common['product'] }}"><img src="/flexee-logo.svg" alt="" class="size-7"></a>
        <div>
            <div class="font-extrabold">{{ $common['product'] }}</div>
            @if ($sub)
                <div class="soft text-[13px]">{{ $sub }}</div>
            @endif
        </div>
        {{ $bar ?? '' }}
        @if ($staffBar)
            <div class="ml-auto"><livewire:ashby.staff-bar :section-id="$barSection" /></div>
        @endif
        @if ($staffBar)
            @php($roleNames = app(\App\Ashby\Content\ContentPack::class)->file('faculty')['admin']['people']['roles'])
            <span class="pill whitespace-nowrap" data-test="role">{{ auth()->user()->name }} · {{ $roleNames[auth()->user()->role] ?? '' }}</span>
        @endif
        @auth
            <form method="POST" action="{{ route('logout') }}" @class(['ml-auto' => ! isset($bar) && ! $staffBar])>
                @csrf
                <button class="soft cursor-pointer text-sm">{{ $common['sign_out'] }}</button>
            </form>
        @endauth
        {{ $nav ?? '' }}
    </header>
    <main class="{{ $narrow ? 'site-narrow' : 'site-main' }}">
        {{ $slot }}
    </main>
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
