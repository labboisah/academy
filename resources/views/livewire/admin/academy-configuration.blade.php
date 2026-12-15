<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Configuration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Academy profile</h1>
        <p class="text-sm text-slate-600">Manage academy identity, contact details, and local settings.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Academy details</h2>
        <form wire:submit="saveProfile" class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="grid gap-1 text-sm">Name
                <input type="text" wire:model="profile.name" class="rounded-md border-slate-300">
                @error('profile.name')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Short name
                <input type="text" wire:model="profile.short_name" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm">Email
                <input type="email" wire:model="profile.email" class="rounded-md border-slate-300">
                @error('profile.email')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Phone
                <input type="text" wire:model="profile.phone" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm sm:col-span-2">Address
                <textarea wire:model="profile.address" class="rounded-md border-slate-300"></textarea>
            </label>
            <div class="grid gap-4 sm:col-span-2 sm:grid-cols-3">
                <label class="grid gap-1 text-sm">Timezone
                    <input type="text" wire:model="profile.timezone" class="rounded-md border-slate-300">
                    @error('profile.timezone')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm">Locale
                    <input type="text" wire:model="profile.locale" maxlength="2" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Currency
                    <input type="text" wire:model="profile.currency" maxlength="3" class="rounded-md border-slate-300">
                </label>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="rounded-md bg-brand-navy px-4 py-2 text-sm font-medium text-white" wire:loading.attr="disabled" wire:target="saveProfile">
                    Save profile
                </button>
            </div>
        </form>
    </section>

</div>
