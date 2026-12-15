<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Administration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Classrooms</h1>
        <p class="text-sm text-slate-600">Maintain teaching spaces used for in-person course schedules.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Create classroom</h2>
        <form wire:submit="saveClassroom" class="mt-5 grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="classroom.name" label="Name" />
            <flux:input wire:model="classroom.code" label="Code" />
            <flux:input wire:model="classroom.capacity" label="Capacity" type="number" min="1" />
            <flux:input wire:model="classroom.location" label="Location" />
            <flux:error name="classroom.name" />
            <flux:error name="classroom.code" />
            <flux:error name="classroom.capacity" />
            <flux:error name="classroom.location" />
            <flux:button type="submit" variant="primary" class="sm:col-span-2" wire:loading.attr="disabled" wire:target="saveClassroom">
                Create classroom
            </flux:button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Classroom list</h2>
        @if ($classrooms->isNotEmpty())
            <ul class="mt-4 divide-y">
                @foreach ($classrooms as $classroom)
                    <li wire:key="classroom-{{ $classroom->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <span class="font-medium text-slate-800">{{ $classroom->name }}</span>
                            <span class="text-slate-500">({{ $classroom->code }})</span>
                            @if ($classroom->location)
                                <span class="block text-slate-600">{{ $classroom->location }}</span>
                            @endif
                            @if ($classroom->capacity)
                                <span class="block text-slate-600">Capacity {{ $classroom->capacity }}</span>
                            @endif
                        </div>
                        @if ($classroom->status !== 'archived')
                            <flux:button size="sm" variant="danger" wire:click="archiveClassroom({{ $classroom->id }})" wire:confirm="Archive this classroom?">
                                Archive
                            </flux:button>
                        @else
                            <flux:badge size="sm">Archived</flux:badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-3 text-sm text-slate-600">No classrooms have been added.</p>
        @endif
    </section>
</div>
