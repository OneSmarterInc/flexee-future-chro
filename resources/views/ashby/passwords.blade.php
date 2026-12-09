@if (! empty($passwords))
    @php
        $P = $words['faculty']['passwords'];
        $all = collect($passwords)->map(fn (array $p): string => $p['name'].', '.$p['email'].', '.($p['password'] ?? ''))->implode("\n");
    @endphp
    <div class="card border-[#ffd84a]" role="status">
        <h2 class="mb-1 text-xl font-bold">{{ $P['title'] }}</h2>
        <p class="soft mb-2 text-[13px]">{{ $P['lead'] }}</p>
        <div class="overflow-x-auto">
            <table class="play-table">
                <thead><tr>@foreach ($P['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($passwords as $p)
                        <tr>
                            <td>{{ $p['name'] }}</td>
                            <td>{{ $p['email'] }} @include('ashby.copy', ['text' => $p['email'], 'P' => $P])</td>
                            <td><code class="font-mono">{{ $p['password'] ?? '' }}</code> @if (! empty($p['password'])) @include('ashby.copy', ['text' => $p['password'], 'P' => $P]) @endif</td>
                            <td class="text-[13px]">{{ $P['notes'][$p['note']] ?? $p['note'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-2">@include('ashby.copy', ['text' => $all, 'P' => $P, 'label' => $P['copy_all']])</div>
    </div>
@endif
