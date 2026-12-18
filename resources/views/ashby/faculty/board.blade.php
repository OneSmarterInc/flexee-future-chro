@php
    $F = $words['faculty'];
    $P = $F['pages'][$page] ?? ['title' => $F['nav']['start'], 'lead' => $F['start']['lead']];
    $title = $page === 'start' ? $F['start']['title'] : $P['title'];
    $lead = $page === 'start' ? (($start['started'] ?? false) ? $F['start']['started_lead'] : $F['start']['lead']) : $P['lead'];
@endphp
<x-site :title="$section['name']" :sub="$title.' · '.$section['name']">
    <x-staff :section-id="$section['id']" :here="$page">
        @include('ashby.faculty._next-step', ['F' => $F])
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $title }}</h1>
                <p class="soft mb-3">{{ $lead }}</p>
            </div>
            @include('ashby.faculty._guide', ['key' => $page])
        </div>
        @if (! empty($F['contents'][$page]) && $page !== 'setup')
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
