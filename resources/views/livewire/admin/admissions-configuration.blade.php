<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="grid gap-1">
            <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Admissions configuration</p>
            <h1 class="text-3xl font-bold text-brand-navy">Programme families</h1>
            <p class="text-sm text-slate-600">Manage application fees and availability for each programme family.</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="startCreate">Create programme family</flux:button>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif
    @error('delete')
        <flux:callout variant="danger" role="alert">{{ $message }}</flux:callout>
    @enderror

    @if ($families->count())
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <flux:table
                :paginate="$families"
                class="subpixel-antialiased [&_td]:text-base [&_td]:text-slate-800 [&_th]:text-base [&_th]:text-slate-700"
            >
                <flux:table.columns>
                    <flux:table.column>Family</flux:table.column>
                    <flux:table.column>Application fee</flux:table.column>
                    <flux:table.column>Programmes</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($families as $family)
                        <flux:table.row :key="$family->id">
                            <flux:table.cell variant="strong">
                                {{ $family->name }}
                                <span class="block text-xs font-normal text-slate-500">{{ $family->code }}</span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $family->fee_currency }} {{ $family->application_fee }}</flux:table.cell>
                            <flux:table.cell>{{ $family->programmes_count }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm">{{ ucfirst($family->status) }}</flux:badge></flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-wrap gap-2">
                                    <flux:button size="sm" wire:click="edit({{ $family->id }})">Edit</flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        wire:click="delete({{ $family->id }})"
                                        wire:confirm="Delete this programme family? Families with programmes or applications cannot be deleted."
                                    >Delete</flux:button>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @else
        <flux:card>
            <flux:heading size="lg">No programme families yet</flux:heading>
            <flux:text class="mt-2">Create a family to configure its application fee and availability.</flux:text>
        </flux:card>
    @endif

    <flux:modal wire:model.self="showForm" class="md:w-[36rem]">
        <form wire:submit="save" class="grid gap-5">
            <div class="grid gap-1">
                <flux:heading size="lg">{{ $familyId ? 'Edit programme family' : 'Create programme family' }}</flux:heading>
                <flux:text>Set the family name, application fee, currency, and status.</flux:text>
            </div>
            <flux:input wire:model="family.name" label="Family name" maxlength="255" />
            <flux:input wire:model="family.code" label="Code" maxlength="30" />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="family.application_fee" label="Application fee" type="number" min="0.01" step="0.01" />
                <flux:input wire:model="family.fee_currency" label="Currency" maxlength="3" />
            </div>
            <flux:select wire:model="family.status" label="Status">
                <flux:select.option value="active">Active</flux:select.option>
                <flux:select.option value="inactive">Inactive</flux:select.option>
            </flux:select>
            <flux:error name="family.name" />
            <flux:error name="family.code" />
            <flux:error name="family.application_fee" />
            <flux:error name="family.fee_currency" />
            <flux:error name="family.status" />
            <div class="flex flex-wrap justify-end gap-3">
                <flux:modal.close>
                    <flux:button type="button" wire:click="cancelForm">Cancel</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                    {{ $familyId ? 'Save changes' : 'Create family' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
