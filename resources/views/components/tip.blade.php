@props(['k', 'pack' => 'faculty'])
@php
    $tips = (array) app(\App\Ashby\Content\ContentPack::class)->file($pack)['tips'];
    $text = (string) ($tips[$k] ?? '');
@endphp
@if ($text !== '')
    {{-- A short note on one part of the page. It opens on hover, on focus and on a tap. --}}
    <span class="tip" x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false" x-on:keydown.escape="open = false" data-test="tip">
        <button type="button" class="tip-dot" x-on:click="open = ! open" x-on:focus="open = true" x-on:blur="open = false" aria-label="{{ $tips['label'] }}" x-bind:aria-expanded="open">i</button>
        <span class="tip-pop" role="tooltip" x-show="open" x-cloak x-transition.opacity.duration.120ms>{{ $text }}</span>
    </span>
@endif
