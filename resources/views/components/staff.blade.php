@php
    $id = $sectionId;
    $pages = $id === null ? [] : [
        ['start', '/faculty/'.$id],
        ['setup', '/faculty/'.$id.'/setup'],
        ['run', '/faculty/'.$id.'/'.$runYear],
        ['after', '/faculty/'.$id.'/after'],
        ['replay', '/faculty/'.$id.'/replay'],
    ];
    $item = 'block rounded-lg px-3 py-2 text-[15px] no-underline hover:bg-[#f6f7f8]';
    $on = 'bg-[#101418] font-semibold text-white hover:bg-[#101418]';
    $noticeKey = session('notice');
@endphp
<div class="grid gap-6 md:grid-cols-[220px_minmax(0,1fr)]" x-data="{ menu: false }">
    <div class="md:hidden">
        <button type="button" class="btn" x-on:click="menu = ! menu" x-bind:aria-expanded="menu">{{ $N['menu'] }}</button>
    </div>
    <aside data-tour="menu" class="md:sticky md:top-20 md:self-start" x-bind:class="menu ? '' : 'max-md:hidden'" aria-label="{{ $N['menu'] }}">
        @if ($id !== null)
            <a href="{{ $isAdmin ? '/admin' : '/faculty' }}" class="soft mb-2 block px-3 text-[14px] no-underline">← {{ $N['all_classes'] }}</a>
        @endif
        @if ($id !== null && count($classes) > 1)
            <label class="field mb-3">{{ $N['class'] }}
                <select x-on:change="window.location = '/faculty/' + $event.target.value">
                    @foreach ($classes as $c)
                        <option value="{{ $c['id'] }}" @selected($c['id'] === $id)>{{ $c['name'] }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <nav class="flex flex-col gap-1" aria-label="{{ $N['menu'] }}">
            @foreach ($pages as [$key, $href])
                <a href="{{ $href }}" @class([$item, $on => $here === $key]) @if ($here === $key) aria-current="page" @endif>{{ $N[$key] }}</a>
            @endforeach
            @if ($id !== null)
                <hr class="my-2">
                <a href="/faculty/{{ $id }}/roster" @class([$item, $on => $here === 'roster']) @if ($here === 'roster') aria-current="page" @endif>{{ $N['roster'] }}</a>
                <p class="soft mt-2 px-3 text-[13px] font-semibold">{{ $N['files'] }}</p>
                <a href="/faculty/{{ $id }}/export/results.csv" class="{{ $item }}">{{ $N['results'] }}</a>
                <a href="/faculty/{{ $id }}/export/gradebook.csv" class="{{ $item }}">{{ $N['gradebook'] }}</a>
                <hr class="my-2">
            @endif
            @if ($isAdmin)
                <a href="/admin" @class([$item, $on => $here === 'admin']) @if ($here === 'admin') aria-current="page" @endif>{{ $N['admin'] }}</a>
                <a href="/admin/archived" data-test="nav-archived" @class([$item, 'pl-7 text-[14px]', $on => $here === 'archived']) @if ($here === 'archived') aria-current="page" @endif>{{ $N['archived'] }}</a>
                <a href="/admin/instructors" @class([$item, $on => $here === 'instructors']) @if ($here === 'instructors') aria-current="page" @endif>{{ $N['instructors'] }}</a>
            @else
                <a href="/faculty" @class([$item, $on => $here === 'classes']) @if ($here === 'classes') aria-current="page" @endif>{{ $N['classes'] }}</a>
            @endif
            <a href="/faculty/help" data-tour="manual" @class([$item, $on => $here === 'help']) @if ($here === 'help') aria-current="page" @endif>{{ $N['help'] }}</a>
        </nav>
    </aside>
    <div class="min-w-0">
        @if ($noticeKey && isset($notices[$noticeKey]))
            <div class="notice flex items-center justify-between gap-3" role="status" x-data="{ shown: true }" x-init="setTimeout(() => shown = false, 4000)" x-show="shown" x-transition.opacity.duration.500ms>
                <span>{{ $notices[$noticeKey] }}</span>
                <button type="button" class="soft cursor-pointer text-sm" x-on:click="shown = false" aria-label="{{ $notices['dismiss'] }}">×</button>
            </div>
        @endif
        @if (isset($pageHelp['pages'][$here]))
            @php($H = $pageHelp['pages'][$here])
            <div x-data="{ open: false }" data-test="page-help" class="lg:grid lg:gap-6" x-bind:class="open ? 'lg:grid-cols-[minmax(0,1fr)_21rem]' : ''">
                <div class="min-w-0 lg:col-start-1 lg:row-start-1">
                    <div class="float-right mb-2 ml-3">
                        <button type="button" class="btn" x-on:click="open = ! open" x-bind:aria-expanded="open">{{ $pageHelp['label'] }}</button>
                    </div>
                    {{ $slot }}
                </div>
                <aside class="card mb-4 text-left text-[15px] max-lg:order-first lg:sticky lg:top-20 lg:col-start-2 lg:row-start-1 lg:self-start" x-show="open" x-cloak aria-label="{{ $pageHelp['label'] }}">
                    <h2 class="mb-1 text-base font-bold">{{ $pageHelp['parts']['purpose'] }}</h2>
                    <p class="mb-3">{{ $H['purpose'] }}</p>
                    <h2 class="mb-1 text-base font-bold">{{ $pageHelp['parts']['buttons'] }}</h2>
                    <ul class="mb-3 list-disc pl-5">
                        @foreach ($H['buttons'] as $line)
                            <li><b>{{ $line['name'] }}</b> {{ $line['text'] }}</li>
                        @endforeach
                    </ul>
                    @if (! empty($H['columns']))
                        <h2 class="mb-1 text-base font-bold">{{ $pageHelp['parts']['columns'] }}</h2>
                        <ul class="mb-3 list-disc pl-5">
                            @foreach ($H['columns'] as $line)
                                <li><b>{{ $line['name'] }}</b> {{ $line['text'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <h2 class="mb-1 text-base font-bold">{{ $pageHelp['parts']['check'] }}</h2>
                    <ul class="mb-3 list-disc pl-5">
                        @foreach ($H['check'] as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn" x-on:click="open = false">{{ $pageHelp['close'] }}</button>
                </aside>
            </div>
        @else
            {{ $slot }}
        @endif
    </div>
</div>
