@php
    $PH = $words['faculty']['page_help'];
    $H = $PH['pages'][$key] ?? null;
@endphp
@if ($H && ! empty($H['steps']))
    <x-page-guide :key="$key" :guide="$H" :labels="$PH['guide'] + ['close' => $PH['close'], 'columns' => $PH['parts']['columns'], 'check' => $PH['parts']['check']]" />
@endif
