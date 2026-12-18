{{-- The concern meter (RW-D42): six half dials. $now and $before are figures; $mini draws the slim strip. --}}
@php
    $D = $words['results']['dials'];
    $colour = ['green' => '#2f7d32', 'amber' => '#e0a100', 'red' => '#c62828', 'none' => '#9aa1a9'];
    $pt = fn (float $deg, float $r): string => round(60 + $r * cos(deg2rad($deg)), 2).' '.round(62 - $r * sin(deg2rad($deg)), 2);
    $fmt = function (array $d) use ($words): string {
        $v = $d['value'];
        return match ($d['key']) {
            'profit' => $d['known'] ? ($v < 0 ? '−' : '+').'$'.number_format(abs($v), 1).'M' : '—',
            'bench' => number_format($v, 2),
            'checking' => round($v).'%',
            'incidents' => $v < 0.05 ? $words['results']['incidents_none'] : ($v < 1 ? $words['results']['incidents_under'] : number_format(round($v))),
            // Item 32: within a point of a colour change, one decimal, so the number and the colour agree.
            'strain', 'trust' => \App\Ashby\Game\Dials::near($d['key'], $v) ? number_format($v, 1) : (string) round($v),
            default => (string) round($v),
        };
    };
    $arrow = ['up' => '▲', 'down' => '▼', 'flat' => '▶'];
@endphp
<section @class(['play-dials', 'mini' => $mini]) data-test="{{ $mini ? 'dials-mini' : 'dials' }}" aria-label="{{ $title }}">
    @if ($mini)
        <p class="play-dials-label" data-test="dials-label">{{ $title }}</p>
    @else
        <h2 class="mb-1">{{ $title }}</h2>
    @endif
    <div class="play-dials-row">
        @foreach (\App\Ashby\Game\Dials::all($now, $before ?? null) as $d)
            @php $label = $D[$d['key']]['label']; @endphp
            <div class="play-dial" data-light="{{ $d['light'] }}" @if ($mini) title="{{ $label }}: {{ $D[$d['key']]['marks'] }}" @endif>
                <svg viewBox="0 0 120 68" role="img" aria-label="{{ $label }}: {{ $fmt($d) }}, {{ $D['lights'][$d['light']] }}@if ($d['trend']), {{ $D['trends'][$d['trend']] }}@endif">
                    @foreach ($d['slices'] as [$from, $to, $light])
                        @if ($from - $to > 0.5)
                            <path d="M {{ $pt($from, 50) }} A 50 50 0 0 1 {{ $pt($to, 50) }}" fill="none" stroke="{{ $colour[$light] }}" stroke-width="12" opacity="0.85"/>
                        @endif
                    @endforeach
                    <line x1="60" y1="62" x2="{{ round(60 + 40 * cos(deg2rad($d['angle'])), 2) }}" y2="{{ round(62 - 40 * sin(deg2rad($d['angle'])), 2) }}" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="60" cy="62" r="4" fill="currentColor"/>
                </svg>
                <b>{{ $fmt($d) }} <span class="play-dial-arrow" aria-hidden="true">{{ $d['trend'] ? $arrow[$d['trend']] : '' }}</span></b>
                <span>{{ $label }}</span>
                @if ($mini)
                    {{-- 17 Dec (option 2): in the band a bar shows where the needle sits, in the dial's colour. --}}
                    <span class="play-dial-bar" aria-hidden="true"><i style="width: {{ max(4, min(100, round((180 - (float) $d['angle']) / 180 * 100))) }}%"></i></span>
                @endif
                @unless ($mini)
                    <small class="soft block text-center">{{ $D['lights'][$d['light']] }}</small>
                @endunless
            </div>
        @endforeach
    </div>
    @if (true)
        {{-- Walk 11 Dec item 16b: the colour rules sit behind one link instead of under every dial. --}}
        <details @class(['text-[14px]', 'mt-2' => ! $mini, 'play-dials-how' => $mini]) data-test="dials-how">
            <summary class="cursor-pointer font-semibold">{{ $D['how'] }}</summary>
            <ul class="mt-1 grid gap-1 pl-5">
                @foreach (\App\Ashby\Game\Dials::all($now, $before ?? null) as $d)
                    <li class="list-disc"><b>{{ $D[$d['key']]['label'] }}:</b> {{ $D[$d['key']]['marks'] }}</li>
                @endforeach
            </ul>
        </details>
    @endif
</section>
