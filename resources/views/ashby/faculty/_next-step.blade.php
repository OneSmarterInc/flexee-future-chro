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
        {{-- Item 37: no button to the page you're already on. --}}
    @php
        $nsTo = trim((string) parse_url($nextStep['href'], PHP_URL_PATH), '/');
        $nsHere = trim(request()->path(), '/');
        // The same page in any year (/after and /after/2030) counts as here; so does Run the year for any year.
        $nsSame = $nsHere === $nsTo || str_starts_with($nsHere, $nsTo.'/')
            || (preg_match('#^faculty/\d+/\d{4}$#', $nsTo) === 1 && preg_match('#^faculty/\d+/\d{4}$#', $nsHere) === 1 && dirname($nsTo) === dirname($nsHere));
    @endphp
    @unless ($nsSame)
        <a class="btn" href="{{ $nextStep['href'] }}" data-test="next-step-go">{{ $nsGo }}</a>
    @endunless
    </div>
@endif
