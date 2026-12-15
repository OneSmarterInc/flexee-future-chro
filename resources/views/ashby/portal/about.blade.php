@php
    $C = $words['common'];
    $P = $C['portal'];
    $O = $C['opening'];
@endphp
<x-site :title="$P['about']" :sub="$P['about']" here="about">
    <h1 class="mb-1 text-3xl font-extrabold">{{ $P['about'] }}</h1>
    <p class="soft mb-5">{{ $P['about_lead'] }}</p>
    <div class="grid gap-4">
        <section class="card my-0" data-test="about-job">
            <h2 class="mb-2 text-xl font-bold text-brand">{{ $O['job_title'] }}</h2>
            <p class="max-w-[75ch] leading-relaxed">{{ $O['job'] }}</p>
        </section>
        <section class="card my-0" data-test="about-why">
            <h2 class="mb-2 text-xl font-bold text-brand">{{ $O['why_title'] }}</h2>
            <p class="mb-3">{{ str_replace('{total}', $total, $O['why_lead']) }}</p>
            <ol class="grid gap-2 sm:grid-cols-2">
                @foreach ($O['why'] as $thing)
                    <li class="flex gap-3 rounded-lg bg-ground px-3 py-2.5"><span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand text-[13px] font-bold text-white">{{ $loop->iteration }}</span><span>{{ $thing }}</span></li>
                @endforeach
            </ol>
        </section>
        <section class="card my-0" data-test="about-each">
            <h2 class="mb-2 text-xl font-bold text-brand">{{ $O['each_title'] }}</h2>
            <ol class="grid gap-2">
                @foreach ($O['each'] as $step)
                    <li class="flex gap-3"><span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-accent text-[13px] font-bold text-brand">{{ $loop->iteration }}</span><span>{{ $step }}</span></li>
                @endforeach
            </ol>
            <p class="notice mt-4">{{ $O['outside'] }}</p>
        </section>
    </div>
</x-site>
