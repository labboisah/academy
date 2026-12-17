<section class="mx-auto max-w-4xl space-y-6 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">Notifications</h1>
        <p class="mt-2 text-slate-600">Announcements sent to your account.</p>
    </header>
    <div class="grid gap-4">
        @forelse ($deliveries as $delivery)
            <article wire:key="notification-{{ $delivery->id }}" class="rounded-xl border border-slate-200 bg-white p-5 {{ $delivery->read_at ? '' : 'border-l-4 border-l-indigo-600' }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="font-semibold">{{ $delivery->announcement->title }}</h2>
                        @if ($delivery->announcement->message_format === 'html')
                            <div class="mt-1 space-y-2 text-slate-700">{!! $delivery->announcement->body !!}</div>
                        @else
                            <p class="mt-1 whitespace-pre-line text-slate-700">{{ $delivery->announcement->body }}</p>
                        @endif
                        @if ($delivery->announcement->attachments->isNotEmpty())
                            <ul class="mt-3 space-y-1 text-sm">
                                @foreach ($delivery->announcement->attachments as $attachment)
                                    <li wire:key="announcement-attachment-{{ $attachment->id }}">
                                        <a
                                            href="{{ route('communications.attachments.download', $attachment->uuid) }}"
                                            class="font-medium text-indigo-700 underline"
                                        >{{ $attachment->original_name }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="mt-3 text-xs text-slate-500">{{ $delivery->announcement->published_at?->toDayDateTimeString() }}</p>
                    </div>
                    @if (! $delivery->read_at)
                        <button type="button" wire:click="markRead({{ $delivery->id }})" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">Mark as read</button>
                    @else
                        <span class="text-sm text-slate-500">Read</span>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-slate-600">You have no announcements yet.</p>
        @endforelse
    </div>
    {{ $deliveries->links() }}
</section>
