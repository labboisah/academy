<section class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">Announcements and communications</h1>
        <p class="mt-2 text-slate-600">Send an in-app announcement to an audience and choose one external delivery channel: email or SMS.</p>
    </header>
    @if (session('status'))<p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>@endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
            <p class="font-medium">The announcement could not be published.</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form wire:submit="publish" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 md:grid-cols-2">
        <h2 class="text-xl font-semibold md:col-span-2">New announcement</h2>
        <label class="grid gap-1 text-sm font-medium md:col-span-2">Title
            <input wire:model="title" required maxlength="160" class="border-slate-300">
        </label>
        <label class="grid gap-1 text-sm font-medium md:col-span-2">Message
            <textarea wire:model="body" required maxlength="10000" rows="5" class="border-slate-300"></textarea>
        </label>
        <label class="grid gap-1 text-sm font-medium">Audience
            <select wire:model.live="audienceType" class="border-slate-300">
                <option value="all">All active users</option>
                <option value="students">Students</option>
                <option value="instructors">Instructors</option>
                <option value="role">Specific role</option>
                <option value="programme">Programme students</option>
                <option value="user">Individual user</option>
            </select>
        </label>
        @if ($audienceType === 'programme')
            <label class="grid gap-1 text-sm font-medium">Programme
                <select wire:model="audienceValue" required class="border-slate-300">
                    <option value="">Select programme</option>
                    @foreach ($programmes as $programme)<option value="{{ $programme->id }}">{{ $programme->name }}</option>@endforeach
                </select>
            </label>
        @elseif ($audienceType === 'role')
            <label class="grid gap-1 text-sm font-medium">Role
                <select wire:model="audienceValue" required class="border-slate-300">
                    <option value="">Select role</option>
                    @foreach ($roles as $role)<option value="{{ $role->name }}">{{ $role->name }}</option>@endforeach
                </select>
            </label>
        @elseif ($audienceType === 'user')
            <div class="grid gap-2 text-sm font-medium">
                <label for="recipientSearch">Find an active user by name or email</label>
                <input id="recipientSearch" type="search" wire:model.live.debounce.300ms="recipientSearch" maxlength="100" placeholder="Type at least 2 characters" class="border-slate-300">
                <select wire:model="audienceValue" required class="border-slate-300">
                    <option value="">Select a user</option>
                    @if ($selectedRecipient)
                        <option value="{{ $selectedRecipient->id }}">{{ $selectedRecipient->name }} ({{ $selectedRecipient->email }})</option>
                    @endif
                    @foreach ($recipientMatches as $recipient)
                        <option wire:key="recipient-option-{{ $recipient->id }}" value="{{ $recipient->id }}">{{ $recipient->name }} ({{ $recipient->email }})</option>
                    @endforeach
                </select>
                @if (mb_strlen(trim($recipientSearch)) >= 2 && $recipientMatches->isEmpty())
                    <p class="font-normal text-slate-500">No active users match that search.</p>
                @endif
            </div>
        @endif
        <label class="grid gap-1 text-sm font-medium">External delivery
            <select wire:model="deliveryChannel" class="border-slate-300">
                <option value="email">Email</option>
                <option value="sms">SMS</option>
            </select>
        </label>
        @if ($deliveryChannel === 'sms')
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900 md:col-span-2">
                SMS may incur provider charges. Messages are sent only to users with a valid phone number. Provider acceptance is not a delivery receipt, and SMS is not automatically retried.
            </p>
        @endif
        <div class="md:col-span-2">
            <button type="submit" @if ($deliveryChannel === 'sms') wire:confirm="This message may incur SMS charges. Continue with SMS delivery?" @endif wire:loading.attr="disabled" class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50">
                <span wire:loading.remove>Publish announcement</span><span wire:loading>Publishing…</span>
            </button>
        </div>
    </form>
    <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <h2 class="p-6 text-xl font-semibold">Published announcements</h2>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left"><tr><th class="px-4 py-3">Title</th><th class="px-4 py-3">Channel</th><th class="px-4 py-3">Audience</th><th class="px-4 py-3">Published</th><th class="px-4 py-3">Email delivered</th><th class="px-4 py-3">SMS accepted</th><th class="px-4 py-3">SMS simulated</th><th class="px-4 py-3">Failed</th><th class="px-4 py-3">SMS unavailable</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($announcements as $announcement)
                    <tr wire:key="announcement-{{ $announcement->id }}">
                        <td class="px-4 py-3">{{ $announcement->title }}</td>
                        <td class="px-4 py-3">{{ ucfirst($announcement->delivery_channel) }}</td>
                        <td class="px-4 py-3">
                            @if ($announcement->audience_type === 'user')
                                {{ $announcement->recipientUser?->name ?? 'Individual user' }}{{ $announcement->recipientUser?->email ? ' ('.$announcement->recipientUser->email.')' : '' }}
                            @else
                                {{ ucfirst($announcement->audience_type) }}{{ $announcement->audience_value ? ': '.$announcement->audience_value : '' }}
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $announcement->published_at?->toDateTimeString() }}</td>
                        <td class="px-4 py-3">{{ $announcement->delivery_channel === 'email' ? $announcement->email_deliveries_count : '—' }}</td>
                        <td class="px-4 py-3">{{ $announcement->delivery_channel === 'sms' ? $announcement->accepted_sms_deliveries_count : '—' }}</td>
                        <td class="px-4 py-3">{{ $announcement->delivery_channel === 'sms' ? $announcement->simulated_sms_deliveries_count : '—' }}</td>
                        <td class="px-4 py-3">{{ $announcement->failed_external_deliveries_count }}</td>
                        <td class="px-4 py-3">{{ $announcement->delivery_channel === 'sms' ? $announcement->sms_unreachable_count : '—' }}</td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-slate-500" colspan="9">No announcements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $announcements->links() }}</div>
    </section>
    <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <h2 class="p-6 text-xl font-semibold">Failed external deliveries</h2>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left"><tr><th class="px-4 py-3">Announcement</th><th class="px-4 py-3">Recipient</th><th class="px-4 py-3">Channel</th><th class="px-4 py-3">Attempts</th><th class="px-4 py-3">Last error</th><th class="px-4 py-3">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($failedDeliveries as $delivery)
                    <tr wire:key="delivery-{{ $delivery->id }}">
                        <td class="px-4 py-3">{{ $delivery->announcement->title }}</td>
                        <td class="px-4 py-3">{{ $delivery->user->name }} ({{ $delivery->user->email }})</td>
                        <td class="px-4 py-3">{{ ucfirst($delivery->channel) }}</td>
                        <td class="px-4 py-3">{{ $delivery->attempts }}</td>
                        <td class="px-4 py-3">{{ $delivery->last_error }}</td>
                        <td class="px-4 py-3">
                            @if ($delivery->channel === 'email')
                                <button type="button" wire:click="retry({{ $delivery->id }})" class="rounded border border-slate-300 px-3 py-1 font-medium">Retry</button>
                            @else
                                Reconcile provider status before considering a manual resend.
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-slate-500" colspan="6">No failed external deliveries.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $failedDeliveries->links() }}</div>
    </section>
</section>
