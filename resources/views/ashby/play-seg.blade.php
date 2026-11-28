@php
    $value = fn ($v): string => is_bool($v) ? (string) (int) $v : (string) $v;
    $current = $value(old($name, $cards[$name] ?? ''));
@endphp
<div class="play-row">
    <div class="play-label"><b>{{ $label }}</b>@if ($hint)<br><small class="soft">{{ $hint }}</small>@endif</div>
    <div class="play-seg" role="radiogroup" aria-label="{{ $label }}">
        @foreach ($options as $o)
            <label><input type="radio" name="{{ $name }}" value="{{ $value($o[0]) }}" @checked($current === $value($o[0]))><span>{{ $o[1] }}</span></label>
        @endforeach
    </div>
</div>
