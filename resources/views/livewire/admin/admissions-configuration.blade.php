<div class="mx-auto max-w-7xl px-4 py-10">
    <h1 class="text-3xl font-bold text-brand-navy">Admissions setup</h1>
    <p class="mt-2 text-sm text-slate-600">Configure each programme family’s application fee and assign programmes. Fees are snapshotted when an applicant starts checkout.</p>

    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">{{ $familyId ? 'Edit programme family' : 'Create programme family' }}</h2>
            <form wire:submit="save" class="mt-4 grid gap-4">
                <label class="grid gap-1 text-sm font-medium">Family name
                    <input type="text" wire:model="family.name" maxlength="255" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Code
                    <input type="text" wire:model="family.code" maxlength="30" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Application fee
                    <input type="number" wire:model="family.application_fee" min="0.01" step="0.01" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Currency
                    <input type="text" wire:model="family.fee_currency" maxlength="3" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Status
                    <select wire:model="family.status" class="rounded-md border-slate-300">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </label>
                <fieldset class="grid gap-2">
                    <legend class="text-sm font-semibold">Programmes in this family</legend>
                    @forelse ($programmes as $programme)
                        <label wire:key="family-programme-{{ $programme->id }}" class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="programmeIds" value="{{ $programme->id }}">
                            <span>{{ $programme->name }} <span class="text-slate-500">({{ $programme->code }})</span></span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-600">Create programmes before assigning a family.</p>
                    @endforelse
                </fieldset>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-brand-navy px-4 py-2 font-semibold text-white disabled:opacity-60">
                        <span wire:loading.remove wire:target="save">Save family</span>
                        <span wire:loading wire:target="save">Saving…</span>
                    </button>
                    @if ($familyId)
                        <button type="button" wire:click="resetForm" class="rounded-lg border border-slate-300 px-4 py-2">Cancel</button>
                    @endif
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Configured programme families</h2>
            <ul class="mt-4 grid gap-3">
                @forelse ($families as $family)
                    <li wire:key="programme-family-{{ $family->id }}" class="rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold">{{ $family->name }} <span class="text-xs text-slate-500">({{ $family->code }})</span></h3>
                                <p class="mt-1 text-sm">{{ $family->fee_currency }} {{ $family->application_fee }} · {{ $family->status }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $family->programmes->pluck('name')->join(', ') ?: 'No programmes assigned' }}
                                </p>
                            </div>
                            <button type="button" wire:click="edit({{ $family->id }})" class="font-semibold text-brand-navy">Edit</button>
                        </div>
                    </li>
                @empty
                    <li class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">No programme families configured. Create one to make programmes available for applications.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
