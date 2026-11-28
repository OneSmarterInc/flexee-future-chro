@php($v = (int) old($name, $cards[$name] ?? 0))
<div class="play-row" x-data="{ v: {{ $v }} }">
    <label for="{{ $name }}" class="play-label"><b>{{ $label }}</b>@if ($hint) <span class="soft">{{ $hint }}</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="range" min="0" max="100" step="{{ $step }}" class="play-short" x-model="v" value="{{ $v }}">
    <output x-text="v + '%'">{{ $v }}%</output>
</div>
