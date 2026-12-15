<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Configuration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Academic Session</h1>
        <p class="text-sm text-slate-600">Create and manage the academic periods used by programmes and enrolments.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Create academic session</h2>
        <form wire:submit="saveSession" class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="grid gap-1 text-sm">Name
                <input type="text" wire:model="session.name" class="rounded-md border-slate-300">
                @error('session.name')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Code
                <input type="text" wire:model="session.code" class="rounded-md border-slate-300">
                @error('session.code')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Starts
                <input type="date" wire:model="session.starts_on" class="rounded-md border-slate-300">
                @error('session.starts_on')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Ends
                <input type="date" wire:model="session.ends_on" class="rounded-md border-slate-300">
                @error('session.ends_on')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Status
                <select wire:model="session.status" class="rounded-md border-slate-300">
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                </select>
                @error('session.status')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="flex items-center gap-2 text-sm sm:pt-6">
                <input type="checkbox" wire:model="session.is_current">
                Current session
            </label>
            <button type="submit" class="w-fit rounded-md bg-brand-navy px-4 py-2 text-sm font-medium text-white sm:col-span-2" wire:loading.attr="disabled" wire:target="saveSession">
                Create session
            </button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Academic sessions</h2>
        @if ($sessions->isNotEmpty())
            <ul class="mt-4 divide-y text-sm">
                @foreach ($sessions as $session)
                    <li wire:key="session-{{ $session->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <span class="font-medium">{{ $session->name }}</span>
                            <span class="text-slate-500">({{ $session->code }})</span>
                            <span class="ml-2 text-slate-600">{{ $session->starts_on->format('M j, Y') }} – {{ $session->ends_on->format('M j, Y') }}</span>
                            @if ($session->is_current)
                                <span class="ml-2 rounded-full bg-emerald-50 px-2 py-1 text-xs font-medium text-emerald-800">Current</span>
                            @endif
                        </div>
                        @if ($session->status !== 'archived')
                            <button type="button" wire:click="archiveSession({{ $session->id }})" wire:confirm="Archive this academic session?" class="text-red-700">
                                Archive
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-3 text-sm text-slate-600">No academic sessions have been created.</p>
        @endif
    </section>
</div>
