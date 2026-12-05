@php
    $common = app(\App\Ashby\Content\ContentPack::class)->file('common');
@endphp
<x-site :title="$common['product']" narrow>
    <p class="text-lg">{{ $message }}</p>
    @if (! empty($poll))
        <p class="soft text-sm">{{ $common['news']['checking'] }}</p>
        <div x-data x-init="setInterval(async () => { try { const r = await fetch('/play/status', { headers: { Accept: 'application/json' } }); const d = await r.json(); if (d.go) { window.location = '/play'; } } catch (e) {} }, 30000)"></div>
    @endif
</x-site>
