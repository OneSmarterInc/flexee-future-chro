<h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $title }}</h1>
<p class="soft mb-5">{{ $lead }}</p>
<div class="grid gap-4" data-test="all-pages">
    @foreach ($groups as $group)
        <section class="card my-0" data-test="pages-group">
            <h2 class="text-lg font-bold text-brand">{{ $group['title'] }}</h2>
            <p class="soft mb-3 text-[13.5px]">{{ $group['about'] }}</p>
            <ul class="grid gap-2 [grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr))]">
                @foreach ($group['links'] as $link)
                    <li>
                        <a href="{{ $link['href'] }}" class="block h-full rounded-lg border border-slate-200 px-3.5 py-2.5 no-underline hover:border-brand/40 hover:bg-ground" data-test="pages-link">
                            <span class="block font-semibold text-brand">{{ $link['label'] }}</span>
                            <span class="soft block text-[13px] leading-snug">{{ $link['about'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
