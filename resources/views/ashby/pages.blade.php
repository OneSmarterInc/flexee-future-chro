{{-- All pages: every page the person can reach, in groups, with a line on each (Marketing portal pattern). --}}
<x-site :title="$title" :sub="$title">
    @if ($staff)
        <x-staff :section-id="null" here="pages">
            @include('ashby.pages-body')
        </x-staff>
    @else
        @include('ashby.pages-body')
    @endif
</x-site>
