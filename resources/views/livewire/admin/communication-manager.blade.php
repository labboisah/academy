<section class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">Announcements and communications</h1>
        <p class="mt-2 text-slate-600">Send an in-app announcement to an audience and choose one external delivery channel: email or SMS.</p>
    </header>
    @if (session('status'))<p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>@endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
            <p class="font-medium">Please correct the highlighted errors.</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form wire:submit="publish" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 md:grid-cols-2">
        <h2 class="text-xl font-semibold md:col-span-2">New announcement</h2>
        <label class="grid gap-1 text-sm font-medium md:col-span-2">Title
            <input wire:model="title" required maxlength="160" class="border-slate-300">
        </label>
        <div class="grid gap-2 text-sm font-medium md:col-span-2">
            <p>Message</p>
            <div
                x-data="announcementEditor"
                x-on:announcement-body-updated.window="setContent($event.detail.body)"
            >
                <div role="toolbar" aria-label="Message formatting" class="flex flex-wrap gap-1 rounded-t-md border border-b-0 border-slate-300 bg-slate-50 p-2">
                    <button type="button" @mousedown.prevent @click="toggleBold" :aria-pressed="toolbar.bold" :class="toolbar.bold ? 'bg-indigo-100' : ''" class="rounded px-2 py-1 font-bold">Bold</button>
                    <button type="button" @mousedown.prevent @click="toggleItalic" :aria-pressed="toolbar.italic" :class="toolbar.italic ? 'bg-indigo-100' : ''" class="rounded px-2 py-1 italic">Italic</button>
                    <button type="button" @mousedown.prevent @click="toggleHeading" :aria-pressed="toolbar.heading" :class="toolbar.heading ? 'bg-indigo-100' : ''" class="rounded px-2 py-1">Heading</button>
                    <button type="button" @mousedown.prevent @click="toggleBulletList" :aria-pressed="toolbar.bulletList" :class="toolbar.bulletList ? 'bg-indigo-100' : ''" class="rounded px-2 py-1">Bullets</button>
                    <button type="button" @mousedown.prevent @click="toggleOrderedList" :aria-pressed="toolbar.orderedList" :class="toolbar.orderedList ? 'bg-indigo-100' : ''" class="rounded px-2 py-1">Numbered</button>
                    <button type="button" @mousedown.prevent @click="openLink" :aria-pressed="toolbar.link" :aria-expanded="linkOpen" class="rounded px-2 py-1 underline">Link</button>
                </div>
                <div wire:ignore>
                    <div x-ref="editor"></div>
                </div>
                <input x-ref="body" type="hidden" wire:model="body" value="{{ $body }}">
                <div x-show="linkOpen" class="mt-2 flex flex-wrap items-end gap-2">
                    <label class="grid min-w-52 flex-1 gap-1">
                        Link URL
                        <input x-model="linkUrl" type="url" placeholder="https://example.com" @keydown.enter.prevent="applyLink" class="border-slate-300">
                    </label>
                    <button type="button" @click="applyLink" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold">Apply link</button>
                    <button type="button" @click="linkOpen = false" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold">Cancel</button>
                </div>
                <p x-show="linkOpen" class="mt-1 text-xs font-normal text-slate-500">Leave the URL empty to remove a link.</p>
                <p x-show="linkError" x-text="linkError" role="alert" class="mt-2 font-normal text-red-700"></p>
            </div>
            <p class="text-xs font-normal text-slate-500">Formatting is sanitized before delivery. SMS recipients receive the message as plain text.</p>
        </div>
        <section class="grid gap-3 rounded-lg border border-slate-200 p-4 md:col-span-2" aria-labelledby="announcement-template-heading">
            <div>
                <h3 id="announcement-template-heading" class="font-semibold">Reusable templates</h3>
                <p class="mt-1 text-sm font-normal text-slate-600">Load a saved title and message, or save the current content for later. Attachments are not included in templates.</p>
            </div>
            <label class="grid gap-1 text-sm font-medium">
                Saved template
                <select wire:model="selectedTemplateId" class="border-slate-300">
                    <option value="">Select a template</option>
                    @foreach ($templates as $template)
                        <option wire:key="announcement-template-option-{{ $template->id }}" value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>
                @if ($templates->isEmpty())
                    <span class="font-normal text-slate-500">No templates saved yet.</span>
                @endif
            </label>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="loadTemplate" wire:loading.attr="disabled" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold disabled:opacity-50">Load selected</button>
                <button type="button" wire:click="deleteTemplate" wire:confirm="Delete this reusable announcement template?" wire:loading.attr="disabled" @disabled(! $selectedTemplateId) class="rounded-lg border border-red-300 px-3 py-2 text-sm font-semibold text-red-700 disabled:opacity-50">Delete selected</button>
            </div>
            <label class="grid gap-1 text-sm font-medium">Template name
                <input wire:model="templateName" maxlength="120" class="border-slate-300">
                @error('templateName')<span role="alert" class="font-normal text-red-700">{{ $message }}</span>@enderror
            </label>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="saveTemplate" wire:loading.attr="disabled" class="rounded-lg border border-indigo-300 px-3 py-2 text-sm font-semibold disabled:opacity-50">Save as new</button>
                <button type="button" wire:click="updateTemplate" wire:loading.attr="disabled" @disabled(! $selectedTemplateId) class="rounded-lg border border-indigo-300 px-3 py-2 text-sm font-semibold disabled:opacity-50">Update selected</button>
            </div>
        </section>
        <label class="grid gap-1 text-sm font-medium md:col-span-2">Attachments
            <input wire:model="attachments" type="file" multiple accept=".pdf,.txt,.jpg,.jpeg,.png,.webp" class="border-slate-300">
            <span class="font-normal text-slate-500">PDF, text, and image files; up to 5 files, 10 MB each. Attachments are available in email and the in-app inbox; SMS itself cannot carry files.</span>
            @error('attachments.*')<span role="alert" class="font-normal text-red-700">{{ $message }}</span>@enderror
        </label>
        <p wire:loading wire:target="attachments" class="text-sm text-slate-600 md:col-span-2">Uploading attachments…</p>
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
