<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Administration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Departments</h1>
        <p class="text-sm text-slate-600">Organize academy staff and academic operations into departments.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Create department</h2>
        <form wire:submit="saveDepartment" class="mt-5 grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="department.name" label="Name" />
            <flux:input wire:model="department.code" label="Code" />
            <flux:error name="department.name" />
            <flux:error name="department.code" />
            <flux:button type="submit" variant="primary" class="sm:col-span-2" wire:loading.attr="disabled" wire:target="saveDepartment">
                Create department
            </flux:button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Department list</h2>
        @if ($departments->isNotEmpty())
            <ul class="mt-4 divide-y">
                @foreach ($departments as $department)
                    <li wire:key="department-{{ $department->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <span class="font-medium text-slate-800">{{ $department->name }} <span class="font-normal text-slate-500">({{ $department->code }})</span></span>
                        @if ($department->is_active)
                            <flux:button size="sm" variant="danger" wire:click="archiveDepartment({{ $department->id }})" wire:confirm="Archive this department?">
                                Archive
                            </flux:button>
                        @else
                            <flux:badge size="sm">Archived</flux:badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-3 text-sm text-slate-600">No departments have been added.</p>
        @endif
    </section>
</div>
