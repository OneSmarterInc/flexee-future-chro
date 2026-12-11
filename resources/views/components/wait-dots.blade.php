{{-- Walk 11 Dec item 25: three bouncing dots while an AI reply or a page is on its way. --}}
@props(['label' => null])
<span {{ $attributes->merge(['class' => 'wait-dots']) }} role="status">
    <span></span><span></span><span></span>
    <span class="sr-only">{{ $label ?? app(\App\Ashby\Content\ContentPack::class)->file('common')['waiting'] }}</span>
</span>
