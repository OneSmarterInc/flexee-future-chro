@php($noticeKey = session('notice'))
{{-- The body of a staff page: its notice and its page help. The frame draws the menu (see StaffMenu). A page with steps carries its own guide under its title (ashby.faculty._guide). --}}
<div class="min-w-0">
    @if ($noticeKey && isset($notices[$noticeKey]))
        <div class="notice flex items-center justify-between gap-3" role="status" x-data="{ shown: true }" x-init="setTimeout(() => shown = false, 4000)" x-show="shown" x-transition.opacity.duration.500ms>
            <span>{{ $notices[$noticeKey] }}</span>
            <button type="button" class="soft cursor-pointer text-sm" x-on:click="shown = false" aria-label="{{ $notices['dismiss'] }}">×</button>
        </div>
    @endif
    @if (isset($pageHelp['pages'][$here]) && empty($pageHelp['pages'][$here]['steps']))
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
