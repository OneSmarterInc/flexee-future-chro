@php
    $F = $words['faculty'];
    $P = $F['pages'][$page] ?? ['title' => $F['nav']['start'], 'lead' => $F['start']['lead']];
    $title = $page === 'start' ? $F['start']['title'] : $P['title'];
    $lead = $page === 'start' ? (($start['started'] ?? false) ? $F['start']['started_lead'] : $F['start']['lead']) : $P['lead'];
@endphp
<x-site :title="$section['name']" :sub="$title.' · '.$section['name']">
    <x-staff :section-id="$section['id']" :here="$page">
        @if (! empty($nextStep))
            {{-- RW-D62: the one thing that needs the instructor now, on every class page. --}}
            @php
                $NS = $F['next_step'];
                $nsText = strtr((string) $F['start']['now'][$nextStep['key']], collect($nextStep['vars'])->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
                $nsGo = $NS['go'][collect(['teach', 'roster', 'setup', 'after', 'replay'])->first(fn ($k) => str_ends_with($nextStep['href'], '/'.$k)) ?? 'run'];
            @endphp
            <div class="card mb-4 flex flex-wrap items-center gap-3 border-l-4 border-l-[#2563eb]" data-test="next-step">
                <span class="font-semibold">{{ $NS['title'] }}:</span>
                <span class="min-w-0 flex-1">{{ $nsText }}</span>
                <a class="btn" href="{{ $nextStep['href'] }}">{{ $nsGo }}</a>
            </div>
        @endif
        <h1 class="mb-1 text-3xl font-extrabold">{{ $title }}</h1>
        <p class="soft mb-3">{{ $lead }}</p>
        @if (! empty($F['contents'][$page]))
            {{-- RW-D62: the page's sections, as a line of links. --}}
            <p class="soft mb-4 text-[14px]" data-test="page-contents">{{ $F['contents']['label'] }}:
                @foreach ($F['contents'][$page] as [$anchor, $label])
                    <a class="underline" href="#{{ $anchor }}">{{ $label }}</a>@if (! $loop->last) · @endif
                @endforeach
            </p>
        @endif
        @error('board') <p class="error" role="alert">{{ $message }}</p> @enderror

        @include('ashby.faculty.pages.'.$page)
    </x-staff>

    @if (! empty($tour))
        @include('ashby.tour', ['name' => 'instructor', 'steps' => $tour, 'words' => $tourWords])
    @endif
</x-site>
