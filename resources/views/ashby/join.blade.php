@php($common = app(\App\Ashby\Content\ContentPack::class)->file('common'))
@php($J = $common['join'])
<x-site :title="$title" narrow>
    <h1 class="mb-2 text-2xl font-bold tracking-tight">{{ $title }}</h1>
    <p class="mb-5">{{ $intro }}</p>
    @if ($blocked)
        <p class="error" role="alert">{{ $blocked }}</p>
    @elseif ($signedIn)
        <form method="POST" action="{{ url('/join/'.$code) }}" class="grid gap-4">
            @csrf
            <p>{{ $signedIn }}</p>
            @error('join') <p class="error" role="alert">{{ $message }}</p> @enderror
            <div><button class="btn btn-main">{{ $J['join_button'] }}</button></div>
        </form>
    @else
        <form method="POST" action="{{ url('/join/'.$code) }}" class="grid gap-4">
            @csrf
            <label class="field">{{ $J['name'] }}
                <input name="name" value="{{ old('name') }}" autocomplete="name" required>
            </label>
            @error('name') <p class="error">{{ $message }}</p> @enderror
            <label class="field">{{ $J['email'] }}
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            </label>
            @error('email') <p class="error">{{ $message }}</p> @enderror
            <label class="field">{{ $J['password'] }}
                <input type="password" name="password" autocomplete="new-password" required>
            </label>
            @error('password') <p class="error">{{ $message }}</p> @enderror
            <label class="field">{{ $J['password_confirmation'] }}
                <input type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            @error('join') <p class="error" role="alert">{{ $message }}</p> @enderror
            <button class="btn btn-main">{{ $J['join_button'] }}</button>
        </form>
        <p class="mt-5">{{ $J['have_signin'] }} <a href="{{ route('login') }}" class="underline">{{ $J['sign_in'] }}</a></p>
    @endif
</x-site>
