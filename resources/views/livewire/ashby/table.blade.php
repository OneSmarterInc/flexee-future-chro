@php
    $C = $words['common'];
    $locked = $confirmed || $viewOnly;
    $asked = count($current['messages'] ?? []);
    $first = explode(' ', (string) ($current['name'] ?? ''))[0];
    $canAsk = ! $locked && $asked < $questionsPerPerson && $minutesLeft >= 1;
    $placeholder = strtr($C['table']['ask_placeholder'], ['{name}' => $first]);
@endphp
{{-- Walk 11 Dec item 6d: one bar for meeting time and checking time. --}}
<div wire:poll.15s>
<p class="play-timebar" data-test="time-bar">{{ strtr($C['table']['time_bar'], ['{used}' => max(0, $tableMinutes - $minutesLeft), '{minutes}' => $tableMinutes, '{checked}' => $checkingUsed, '{checking}' => $checkingMinutes]) }}</p>
<div class="play-two">
    <div>
        <h3 class="mb-1.5 text-[17px] font-bold">{{ $C['table']['talk_title'] }}</h3>
        <div class="play-who" role="tablist">
            @foreach ($people as $p)
                <button type="button" wire:click="$set('person', '{{ $p['key'] }}')" @class(['on' => $p['key'] === $person]) role="tab" aria-selected="{{ $p['key'] === $person ? 'true' : 'false' }}">
                    {{ $p['name'] }}<br><small>{{ $p['role'] }}</small>@if (isset($C['table']['cares'][$p['key']]))<br><small class="soft" data-test="cares">{{ $C['table']['cares'][$p['key']] }}</small>@endif
                </button>
            @endforeach
        </div>
        <div class="play-chat" aria-live="polite" x-data x-init="$el.scrollTop = $el.scrollHeight" x-effect="$el.scrollTop = $el.scrollHeight">
            <p class="play-msg">{{ $current['opens'] ?? '' }}</p>
            @foreach ($current['messages'] ?? [] as $m)
                <p class="play-msg me">{{ $m['question'] }}</p>
                <p @class(['play-msg', 'new' => $m['new']])>
                    {{ $m['answer'] }}
                    @if ($m['ai'])
                        <small class="play-src">{{ strtr($C['table']['source'], ['{name}' => $current['name'], '{year}' => $year]) }}</small>
                    @endif
                </p>
            @endforeach
            <p class="play-msg" wire:loading.block wire:target="ask" data-test="table-wait"><x-wait-dots /></p>
        </div>
        <form class="play-ask" wire:submit="ask">
            <input wire:model="question" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off" maxlength="500" @disabled($locked)>
            <button class="btn btn-main" wire:loading.attr="disabled" @disabled(! $canAsk)>{{ $C['table']['ask'] }}</button>
        </form>
        @error('question') <p class="error">{{ $message }}</p> @enderror
        <div class="play-sugg">
            @foreach ($current['suggested'] ?? [] as $s)
                <button type="button" class="btn" wire:click="ask(@js($s))" wire:loading.attr="disabled" @disabled(! $canAsk)>{{ $s }}</button>
            @endforeach
        </div>
        <p class="play-note">{{ strtr($C['table']['left'], ['{count}' => max(0, $questionsPerPerson - $asked), '{name}' => $first]) }}</p>
    </div>
    <div class="card play-panel">
        <p class="soft mb-1 text-[13px] font-bold uppercase">{{ $C['table']['check_title'] }}</p>
        @php [$before, $after] = array_pad(explode('{figure}', $plan['claim'], 2), 2, ''); @endphp
        <h3 class="mb-1.5 text-[17px] font-bold">{{ $plan['title'] }}</h3>
        <p class="mb-3">{{ $plan['lead'] }}</p>
        <p class="mb-3"><b>{{ $before }}@if (preg_match('/\d/', (string) $plan['figure']))<span class="play-slab">{{ $plan['figure'] }}</span>@else{{ $plan['figure'] }}@endif{{ $after }}</b></p>
        @if ($guided)
            <p class="soft mb-3 text-[14px]" data-test="guided-plan">{{ $words['cards']['governance']['guided_plan'] }}</p>
        @endif
        <p class="soft mb-2 text-[14px]" data-test="doc-note">{{ $C['table']['doc_note'] }}</p>
        @foreach ($plan['checks'] as $k)
            @if ($k['found'])
                <div class="play-found"><b>{{ $k['label'] }}.</b> {{ $k['found'] }}</div>
            @else
                <button type="button" class="btn my-1 w-full" wire:click="check(@js($k['id']))" wire:loading.attr="disabled"
                    @disabled($locked || $checkingUsed + $k['minutes'] > $checkingMinutes || $minutesLeft < $k['minutes'])>
                    {{ strtr($C['table']['check_button'], ['{label}' => $k['label'], '{minutes}' => $k['minutes']]) }}
                </button>
            @endif
        @endforeach
        <p wire:loading.block wire:target="check"><x-wait-dots /></p>
        @error('check') <p class="error">{{ $message }}</p> @enderror
    </div>
</div>
</div>
