{{-- RW-D62: Teach this now, on its own page. --}}
@php
    $F = $words['faculty'];
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
@endphp
@include('ashby.faculty.pages._teach')
