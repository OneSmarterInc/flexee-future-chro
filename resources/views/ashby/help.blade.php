@php($W = $words['manual'])
@php($heading = $audience === 'instructor' ? $W['instructor_title'] : $W['participant_title'])
<x-site :title="$heading" :sub="$heading" here="guide">
    @if ($audience === 'instructor')
        <x-staff :section-id="null" here="help">
            @include('ashby.help-body')
        </x-staff>
    @else
        @include('ashby.help-body')
    @endif
</x-site>
