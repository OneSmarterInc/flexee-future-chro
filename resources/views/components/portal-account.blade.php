@props(['role', 'words'])
{{-- The top right of every signed-in page: the person's initial and name, and a menu with their account and Sign out. --}}
@php($me = auth()->user())
@if ($me)
    <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="relative" data-test="user-menu">
        <button type="button" x-on:click="open = ! open" aria-haspopup="true" x-bind:aria-expanded="open" title="{{ $me->name }} · {{ $role }}" class="flex h-9 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-300 bg-white pr-2.5 pl-1.5 hover:border-slate-400 hover:bg-[#F4F6F9]" data-test="user-menu-button">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#142B4A] text-xs font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
            <span class="hidden max-w-40 truncate text-sm font-semibold text-[#142B4A] sm:inline" data-test="role">{{ $me->name }}</span>
            <svg aria-hidden="true" class="size-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute right-0 z-40 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-2 text-left shadow-xl" data-test="user-menu-panel">
            <div class="border-b border-slate-200 px-3 pt-2 pb-3">
                <p class="truncate text-sm font-semibold text-[#142B4A]">{{ $me->name }}</p>
                <p class="truncate text-[13px] text-slate-600">{{ $me->email }}</p>
                <p class="mt-1.5 inline-block rounded-full bg-[#E8EDF4] px-2.5 py-0.5 text-xs font-semibold text-[#142B4A]">{{ $role }}</p>
            </div>
            <div class="flex flex-col gap-0.5 py-2">
                <a href="{{ route('profile.edit') }}" class="portal-account-item">{{ $words['profile'] }}</a>
                <a href="{{ route('security.edit') }}" class="portal-account-item">{{ $words['security'] }}</a>
                {{ $slot }}
            </div>
            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 pt-2">
                @csrf
                <button type="submit" class="portal-account-item cursor-pointer !text-red-800" data-test="sign-out">{{ $words['sign_out'] }}</button>
            </form>
        </div>
    </div>
@endif
