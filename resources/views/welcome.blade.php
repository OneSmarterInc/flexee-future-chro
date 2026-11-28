@php($common = app(\App\Ashby\Content\ContentPack::class)->file('common'))
@php($w = $common['welcome'])
<x-site :title="$common['product']" :sub="$w['tagline']">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 py-10">
        <h1 class="text-3xl leading-tight font-extrabold sm:text-4xl">{{ $w['headline'] }}</h1>
        <p class="soft max-w-prose text-lg">{{ $w['lead'] }}</p>
        <div>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-main">{{ $w['go_on'] }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-main">{{ $w['sign_in'] }}</a>
            @endauth
        </div>
    </div>
</x-site>
