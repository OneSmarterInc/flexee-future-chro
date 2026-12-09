@php
    $F = $words['faculty'];
    $P = $F['pages'][$page] ?? ['title' => $F['nav']['start'], 'lead' => $F['start']['lead']];
    $title = $page === 'start' ? $F['start']['title'] : $P['title'];
    $lead = $page === 'start' ? (($start['started'] ?? false) ? $F['start']['started_lead'] : $F['start']['lead']) : $P['lead'];
@endphp
<x-site :title="$section['name']" :sub="$title.' · '.$section['name']">
    <x-staff :section-id="$section['id']" :here="$page">
        <h1 class="mb-1 text-3xl font-extrabold">{{ $title }}</h1>
        <p class="soft mb-3">{{ $lead }}</p>
        @error('board') <p class="error" role="alert">{{ $message }}</p> @enderror

        @include('ashby.faculty.pages.'.$page)
    </x-staff>

    @if (! empty($tour))
        @include('ashby.tour', ['name' => 'instructor', 'steps' => $tour, 'words' => $tourWords])
    @endif
</x-site>
