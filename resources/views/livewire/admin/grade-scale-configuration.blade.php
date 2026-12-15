<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Configuration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Grade Scale</h1>
        <p class="text-sm text-slate-600">Define score bands and the grades used to evaluate academic results.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Create grade scale</h2>
        <form wire:submit="saveGradingScale" class="mt-5 grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm">Name
                    <input type="text" wire:model="gradingScale.name" class="rounded-md border-slate-300">
                    @error('gradingScale.name')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm">Code
                    <input type="text" wire:model="gradingScale.code" class="rounded-md border-slate-300">
                    @error('gradingScale.code')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm">Minimum score
                    <input type="number" step="0.01" wire:model="gradingScale.minimum_score" class="rounded-md border-slate-300">
                    @error('gradingScale.minimum_score')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm">Maximum score
                    <input type="number" step="0.01" wire:model="gradingScale.maximum_score" class="rounded-md border-slate-300">
                    @error('gradingScale.maximum_score')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                </label>
            </div>
            <div class="grid gap-4">
                @foreach ($gradingItems as $index => $item)
                    <div wire:key="grade-{{ $index }}" class="grid gap-3 rounded-md border border-slate-200 p-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="grid gap-1 text-sm">Grade
                            <input type="text" wire:model="gradingItems.{{ $index }}.grade" class="rounded-md border-slate-300">
                            @error("gradingItems.{$index}.grade")<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1 text-sm">Minimum
                            <input type="number" step="0.01" wire:model="gradingItems.{{ $index }}.minimum_score" class="rounded-md border-slate-300">
                            @error("gradingItems.{$index}.minimum_score")<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1 text-sm">Maximum
                            <input type="number" step="0.01" wire:model="gradingItems.{{ $index }}.maximum_score" class="rounded-md border-slate-300">
                            @error("gradingItems.{$index}.maximum_score")<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1 text-sm">Remark
                            <input type="text" wire:model="gradingItems.{{ $index }}.remark" class="rounded-md border-slate-300">
                            @error("gradingItems.{$index}.remark")<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="w-fit rounded-md bg-brand-navy px-4 py-2 text-sm font-medium text-white" wire:loading.attr="disabled" wire:target="saveGradingScale">
                Save grade scale
            </button>
        </form>
    </section>
</div>
