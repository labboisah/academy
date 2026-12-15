<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Administration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Facilitators</h1>
        <p class="text-sm text-slate-600">Create and review facilitator accounts. Facilitators receive the Instructor role.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Create facilitator account</h2>
        <p class="mt-1 text-sm text-slate-600">A verification email will be sent to the facilitator's email address.</p>
        <form wire:submit="createFacilitator" class="mt-5 grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="name" label="Full name" autocomplete="name" />
            <flux:input wire:model="email" label="Email" type="email" autocomplete="email" />
            <flux:error name="name" />
            <flux:error name="email" />
            <flux:button type="submit" variant="primary" class="sm:col-span-2" wire:loading.attr="disabled" wire:target="createFacilitator">
                Create facilitator
            </flux:button>
        </form>
    </section>

    <section class="grid gap-3">
        <h2 class="text-xl font-semibold text-brand-navy">Facilitator accounts</h2>
        @if ($facilitators->count())
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <flux:table :paginate="$facilitators" class="subpixel-antialiased [&_td]:text-base [&_td]:text-slate-800 [&_th]:text-base [&_th]:text-slate-700">
                    <flux:table.columns>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>Account status</flux:table.column>
                        <flux:table.column>Email status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($facilitators as $facilitator)
                            <flux:table.row :key="$facilitator->id">
                                <flux:table.cell variant="strong">{{ $facilitator->name }}</flux:table.cell>
                                <flux:table.cell>{{ $facilitator->email }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($facilitator->status) }}</flux:badge></flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm">{{ $facilitator->hasVerifiedEmail() ? 'Verified' : 'Pending verification' }}</flux:badge>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        @else
            <flux:card>
                <flux:heading size="lg">No facilitators yet</flux:heading>
                <flux:text class="mt-2">Create a facilitator account to give an instructor access to the academy.</flux:text>
            </flux:card>
        @endif
    </section>
</div>
