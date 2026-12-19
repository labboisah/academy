@props(['user'])

@php($avatarPath = $user->userProfile?->avatar_path)

<div
    x-data="{ open: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative"
>
    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open"
        aria-expanded="false"
        aria-label="Account options for {{ $user->name }}"
        class="inline-flex size-10 items-center justify-center overflow-hidden rounded-full border border-slate-200 bg-brand-navy font-bold text-white shadow-sm transition hover:ring-2 hover:ring-brand-navy/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy"
    >
        @if (filled($avatarPath))
            <img src="{{ route('profile.avatar') }}" alt="" class="size-full object-cover">
        @else
            <span aria-hidden="true">{{ $user->initials() }}</span>
        @endif
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.origin.top.right
        class="absolute right-0 z-50 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
    >
        <div class="grid gap-1 border-b border-slate-100 px-4 py-3">
            <span class="truncate font-semibold text-brand-navy">{{ $user->name }}</span>
            <span class="truncate text-sm font-normal text-slate-500">{{ $user->email }}</span>
        </div>
        <div class="grid gap-1 p-2 text-sm font-semibold text-slate-700">
            <a
                href="{{ route('profile.edit') }}"
                @click="open = false"
                class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy"
            >
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                Profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    aria-label="Sign out"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left transition hover:bg-red-50 hover:text-brand-red focus-visible:outline-2 focus-visible:outline-brand-red"
                >
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5m5 5H3"></path><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"></path></svg>
                    Sign out
                </button>
            </form>
        </div>
    </div>
</div>
