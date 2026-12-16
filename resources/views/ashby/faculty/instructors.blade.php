@php
    $F = $words['faculty'];
    $A = $F['admin'];
    $I = $A['instructors'];
@endphp
<x-site :title="$I['title']" :sub="$words['common']['company']">
    <x-staff :section-id="null" here="instructors">
    <h1 class="mb-1 text-2xl font-bold tracking-tight">{{ $I['title'] }}</h1>
    <p class="soft mb-4">{{ $I['lead'] }}</p>
    @foreach ($errors->all() as $e)
        <p class="error" role="alert">{{ $e }}</p>
    @endforeach
    @include('ashby.passwords', ['passwords' => $passwords])

    <div class="overflow-x-auto">
        <table class="play-table">
            <thead><tr>@foreach ($I['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($instructors as $i)
                    <tr>
                        <td class="font-semibold">{{ $i['name'] }}</td>
                        <td>{{ $i['email'] }}</td>
                        <td>{{ $A['people']['roles'][$i['role']] ?? $i['role'] }}</td>
                        <td class="text-[13px]">{{ implode(', ', $i['leads']) }}</td>
                        <td class="text-right">
                            @if ($i['role'] === 'faculty')
                                <form method="POST" action="/admin/logins/{{ $i['id'] }}/password">@csrf<button class="btn">{{ $A['people']['new_password'] }}</button></form>
                            @else
                                <span class="soft text-[13px]">{{ $I['own'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <section class="card mt-6">
        <h2 class="mb-3 text-xl font-bold">{{ $A['login']['title'] }}</h2>
        <form method="POST" action="/admin/logins" class="fields">
            @csrf
            <label>{{ $A['login']['name'] }} <input name="name" value="{{ old('name') }}" required></label>
            <label>{{ $A['login']['email'] }} <input type="email" name="email" value="{{ old('email') }}" required></label>
            <button class="btn btn-main">{{ $A['login']['button'] }}</button>
        </form>
        <p class="soft mt-2 text-[13px]">{{ $A['login']['note'] }}</p>
    </section>

    <h2 class="mt-7 mb-2 text-xl font-bold">{{ $A['reporting']['title'] }}</h2>
    @if ($reporting['enabled'] ?? false)
        <p class="soft mb-2 text-[13px]">{{ $A['reporting']['lead'] }}</p>
        <p class="mb-2"><code class="font-mono">{{ $reporting['url'] }}</code></p>
        @if (count($reporting['connections']) === 0)
            <p class="soft text-[13px]">{{ $A['reporting']['none'] }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="play-table">
                    <thead><tr>@foreach ($A['reporting']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($reporting['connections'] as $c)
                            <tr>
                                <td>{{ $c['client'] }}</td>
                                <td>{{ $c['by'] }}</td>
                                <td>{{ $c['last_used'] ?? $A['reporting']['never'] }}</td>
                                <td>
                                    @if ($c['active'])
                                        <form method="POST" action="/admin/reporting/{{ $c['id'] }}/revoke">
                                            @csrf
                                            <button class="btn">{{ $A['reporting']['revoke'] }}</button>
                                        </form>
                                    @else
                                        <span class="soft text-[13px]">{{ $A['reporting']['ended'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        <p class="soft text-[13px]">{{ $A['reporting']['off'] }}</p>
    @endif
    </x-staff>
</x-site>
