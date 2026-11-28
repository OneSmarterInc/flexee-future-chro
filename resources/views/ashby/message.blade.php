@php($common = app(\App\Ashby\Content\ContentPack::class)->file('common'))
<x-site :title="$common['product']" narrow>
    <p class="text-lg">{{ $message }}</p>
</x-site>
