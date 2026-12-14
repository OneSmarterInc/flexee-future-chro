{{-- On every page about a class: which class, its format, its time zone, where it stands, and which year is on now. --}}
@php
    $pill = ['not_started' => 'bg-amber-100 text-amber-900', 'running' => 'bg-emerald-100 text-emerald-900', 'done' => 'bg-[#E8EDF4] text-navy'][$strip['stage']];
    $cell = 'min-w-0 border-l border-slate-200 pl-4 first:border-l-0 first:pl-0';
    $cap = 'text-[11px] font-semibold tracking-wider text-slate-500 uppercase';
@endphp
<section aria-label="{{ $S['label'] }}" class="border-b border-slate-200 bg-[#F8FAFC] px-[max(3vw,16px)] py-2" data-test="class-strip">
    <dl class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <div class="{{ $cell }} flex-[1_1_220px]">
            <dt class="{{ $cap }}">{{ $S['class'] }}</dt>
            <dd class="truncate text-[15px] font-bold text-navy" data-test="strip-name">{{ $strip['name'] }}</dd>
            <dd class="truncate text-[12.5px] text-slate-600">{{ $strip['format'] }}</dd>
        </div>
        <div class="{{ $cell }}"><dt class="{{ $cap }}">{{ $S['zone'] }}</dt><dd class="text-sm font-semibold text-slate-800" title="{{ $strip['zoneName'] }}" data-test="strip-zone">{{ $strip['zone'] }} <span class="font-normal text-slate-600">· {{ $strip['zoneName'] }}</span></dd></div>
        <div class="{{ $cell }}"><dt class="{{ $cap }}">{{ $S['status'] }}</dt><dd><span class="rounded-full px-2.5 py-0.5 text-[13px] font-semibold whitespace-nowrap {{ $pill }}" data-test="strip-status">{{ $strip['stageLabel'] }}</span></dd></div>
        <div class="{{ $cell }}"><dt class="{{ $cap }}">{{ $S['year'] }}</dt><dd class="text-sm font-semibold text-navy" data-test="strip-year">{{ $strip['year'] }}</dd>@if ($strip['note'] !== '')<dd class="text-[12.5px] text-slate-600" data-test="strip-note">{{ $strip['note'] }}</dd>@endif</div>
    </dl>
</section>
