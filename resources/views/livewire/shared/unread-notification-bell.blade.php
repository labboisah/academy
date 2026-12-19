<a
    href="{{ route('notifications.index') }}"
    aria-label="Notifications, {{ $unreadCount }} unread"
    class="relative inline-flex size-10 items-center justify-center rounded-full text-slate-600 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy"
>
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
    <span class="sr-only">Notifications</span>
    @if ($unreadCount > 0)
        <span aria-hidden="true" class="absolute right-0 top-0 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-brand-red px-1 text-[0.65rem] font-bold leading-none text-white ring-2 ring-white">
            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
        </span>
    @endif
</a>
