@php $N = $words['faculty']['nav']; @endphp
<nav class="mb-4 flex flex-wrap gap-2" aria-label="Menu">
    @if ($sectionId !== null)
        <a href="/faculty/{{ $sectionId }}" @class(['btn', 'btn-main' => $here === 'board'])>{{ $N['board'] }}</a>
        <a href="/faculty/{{ $sectionId }}/roster" @class(['btn', 'btn-main' => $here === 'roster'])>{{ $N['roster'] }}</a>
        <a href="/faculty/{{ $sectionId }}/export/results.csv" class="btn">{{ $N['results'] }}</a>
        <a href="/faculty/{{ $sectionId }}/export/gradebook.csv" class="btn">{{ $N['gradebook'] }}</a>
    @endif
    <a href="/faculty" @class(['btn', 'btn-main' => $here === 'classes'])>{{ $N['classes'] }}</a>
    <a href="/faculty/help" @class(['btn', 'btn-main' => $here === 'help'])>{{ $N['help'] }}</a>
    @if ($isAdmin)
        <a href="/admin" @class(['btn', 'btn-main' => $here === 'admin'])>{{ $N['admin'] }}</a>
    @endif
</nav>
