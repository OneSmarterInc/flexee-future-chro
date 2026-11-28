@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
<x-site :title="$F['title']" :sub="$words['common']['company']">
    @include('ashby.staff-nav', ['sectionId' => null, 'here' => 'classes', 'isAdmin' => auth()->user()?->isAdmin() ?? false])
    <h1 class="mb-2 text-3xl font-extrabold">{{ $F['title'] }}</h1>
    <p class="soft mb-4">{{ $F['lead'] }}</p>
    @if (count($sections) === 0)
        <p>{{ $F['no_classes'] }}</p>
    @endif
    @foreach ($sections as $s)
        <div class="card flex flex-wrap items-center gap-3">
            <a href="/faculty/{{ $s['id'] }}" class="btn btn-main">{{ $s['name'] }}</a>
            <span class="soft">{{ $t($F['teams_count'], ['count' => $s['teams']]) }}</span>
        </div>
    @endforeach
    <h2 class="mt-8 mb-1 text-xl font-bold">{{ $F['sample_button'] }}</h2>
    <p class="soft mb-3">{{ $F['sample_note'] }}</p>
    <form method="POST" action="/faculty/sample" class="flex flex-wrap items-end gap-2">
        @csrf
        <label class="field">{{ $F['future']['title'] }}
            <select name="future">
                @foreach ($futures as $f)
                    <option value="{{ $f }}">{{ $F['future']['names'][$f] }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-main">{{ $F['sample_button'] }}</button>
    </form>
</x-site>
