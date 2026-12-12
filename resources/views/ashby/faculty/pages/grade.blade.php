{{-- RW-D69: one team's paragraph, graded on four parts, as in DigitalCo. The team's work on the left, the grade on the right. --}}
@php
    $F = $words['faculty'];
    $G = $F['grades'];
    $R = app(\App\Ashby\Content\ContentPack::class)->file('results');
    $t = fn (string $text, array $vars = []): string => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    $base = '/faculty/'.$section['id'];
    $aiOn = fn (string $id): bool => (bool) (collect($ai['features'])->firstWhere('id', $id)['on'] ?? false);
    $draftParts = (array) ($grade['draft']['parts'] ?? []);
    $saved = (array) ($grade['parts'] ?? []);
    $start = [];
    foreach ([0, 1, 2, 3] as $i) {
        $aiScore = isset($draftParts[$i]['score']) ? (float) $draftParts[$i]['score'] : null;
        $start[] = ['ai' => $aiScore, 'adjust' => isset($saved[$i]['adjustment']) ? (float) $saved[$i]['adjustment'] : 0.0, 'reason' => (string) ($draftParts[$i]['reason'] ?? '')];
    }
    $feedback = $grade['feedback'] ?? ($grade['draft']['feedback'] ?? '');
    $f = $grade['figures'];
    $fmt = fn (float $n): string => rtrim(rtrim(number_format($n, 1), '0'), '.');
@endphp
<p class="mb-3"><a class="underline" href="{{ $base }}/after/{{ $year }}?tab=marks">← {{ $G['back'] }}</a></p>
<h2 class="mb-3 text-xl font-bold">{{ $grade['team']['name'] }} · {{ $year }}</h2>
<form method="POST" action="{{ $base }}/grade/{{ $grade['team']['id'] }}/{{ $year }}" data-test="grade-form"
    x-data="{ parts: @js($start), get total() { return this.parts.reduce((s, p) => s + Math.min(2.5, Math.max(0, (p.ai ?? 0) + (Number(p.adjust) || 0))), 0); } }">
    @csrf
    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <h3 class="mb-1 text-[13px] font-bold uppercase tracking-wide text-[#5b6470]">{{ $G['paragraph'] }}</h3>
            <p class="card" data-test="grade-paragraph">{{ $grade['paragraph'] }}</p>
            @if ($grade['reply'])
                <h3 class="mt-4 mb-1 text-[13px] font-bold uppercase tracking-wide text-[#5b6470]">{{ $G['reply'] }}</h3>
                <p class="card text-[14px]">{{ $grade['reply'] }}</p>
            @endif
            <h3 class="mt-4 mb-1 text-[13px] font-bold uppercase tracking-wide text-[#5b6470]">{{ $G['saw'] }}</h3>
            <p class="card text-[14px]" data-test="grade-figures">
                {{ $G['profit'] }}: ${{ number_format((float) $f['profit'] / 1e6, 1) }}M ·
                {{ $R['dials']['strain']['label'] }}: {{ \App\Ashby\Ai\Writer::dial('strain', (float) $f['strain']) }} ·
                {{ $R['dials']['trust']['label'] }}: {{ \App\Ashby\Ai\Writer::dial('trust', (float) $f['trust']) }} ·
                {{ $R['dials']['bench']['label'] }}: {{ number_format((float) ($f['expert_bench'] ?? 1), 2) }}@isset($f['wall_ratio']) ·
                {{ $R['dials']['checking']['label'] }}: {{ round(100 * (float) $f['wall_ratio']) }}%@endisset
            </p>
        </div>
        <div>
            <h3 class="mb-1 text-[13px] font-bold uppercase tracking-wide text-[#5b6470]">{{ $G['parts_title'] }}</h3>
            <p class="soft mb-2 text-[13px]">{{ $G['hint'] }}</p>
            @if ($grade['draft_note'] && $draftParts === [])
                <p class="soft mb-2 text-[13px]">{{ $t($G['no_draft'], ['reason' => rtrim((string) $grade['draft_note'], '.')]) }}</p>
            @endif
            @foreach ($G['parts'] as $i => [$name, $hint])
                <div class="card mb-2" data-test="grade-part-{{ $i }}">
                    {{-- Item 48: the part's name on its own line; item 49: the adjustment is a bordered box. --}}
                    <b class="block">{{ $name }}</b>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-[14px]">
                        <span class="soft">{{ $start[$i]['ai'] === null ? $G['no_ai'] : $t($G['part_line'], ['score' => $fmt($start[$i]['ai'])]) }}</span>
                        <span class="soft">·</span>
                        <label class="flex items-center gap-1.5">{{ $G['adjust'] }}
                            <input type="number" name="adjust[{{ $i }}]" step="0.5" min="-2.5" max="2.5" class="grade-adjust" x-model="parts[{{ $i }}].adjust" data-test="grade-adjust-{{ $i }}"></label>
                        <b class="ml-auto" x-text="'= ' + Math.min(2.5, Math.max(0, (parts[{{ $i }}].ai ?? 0) + (Number(parts[{{ $i }}].adjust) || 0)))">= {{ $fmt(min(2.5, max(0, ($start[$i]['ai'] ?? 0) + $start[$i]['adjust']))) }}</b>
                    </div>
                    <p class="soft mt-1 mb-0 text-[13px]">{{ $start[$i]['reason'] !== '' ? $start[$i]['reason'] : $hint }}</p>
                </div>
            @endforeach
            @error('adjust') <p class="error">{{ $message }}</p> @enderror
            @error('adjust.*') <p class="error">{{ $message }}</p> @enderror
            <p class="mt-2 text-lg font-bold" data-test="grade-total" x-text="@js($G['total']).replace('{total}', Math.round(total * 10) / 10)">{{ $t($G['total'], ['total' => $fmt(array_sum(array_map(fn ($p) => min(2.5, max(0, ($p['ai'] ?? 0) + $p['adjust'])), $start)))]) }}</p>

            <label class="field mt-3">{{ $G['note'] }}
                <textarea name="note" rows="2" maxlength="1000" data-test="grade-note">{{ old('note', $grade['note']) }}</textarea></label>

            <div class="mt-3 flex items-center justify-between gap-2">
                <b>{{ $G['feedback'] }}</b>
                @if ($ai['available'] && $aiOn('marking'))
                    <button class="btn" formaction="{{ $base }}/teams/{{ $grade['team']['id'] }}/years/{{ $year }}/mark/draft" formnovalidate data-test="grade-draft-again">{{ $G['draft_again'] }}</button>
                @endif
            </div>
            {{-- Item 50: tall enough for the whole draft, and it grows as you type. --}}
            <textarea name="feedback" rows="8" maxlength="2000" class="grade-feedback mt-1 w-full" data-test="grade-feedback"
                x-data x-init="const fit = () => { $el.style.height = 'auto'; $el.style.height = ($el.scrollHeight + 4) + 'px' }; $nextTick(fit)" x-on:input="$el.style.height = 'auto'; $el.style.height = ($el.scrollHeight + 4) + 'px'">{{ old('feedback', $feedback) }}</textarea>
            <p class="soft text-[13px]">{{ $G['feedback_hint'] }}</p>
        </div>
    </div>
    <div class="mt-4 flex justify-end">
        <button class="btn btn-main" data-test="grade-save">{{ $grade['graded'] ? $G['save_changes'] : $G['save'] }}</button>
    </div>
</form>
