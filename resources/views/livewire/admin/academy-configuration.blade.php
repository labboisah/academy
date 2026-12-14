<div class="mx-auto max-w-7xl px-4 py-10">
    <h1 class="text-3xl font-bold">Academy configuration</h1>
    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Academy profile</h2>
            <form wire:submit="saveProfile" class="mt-5 grid gap-4">
                <label class="grid gap-1 text-sm">Name
                    <input type="text" wire:model="profile.name" class="rounded-md border-slate-300">
                </label>
                @error('profile.name')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <label class="grid gap-1 text-sm">Short name
                    <input type="text" wire:model="profile.short_name" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Email
                    <input type="email" wire:model="profile.email" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Phone
                    <input type="text" wire:model="profile.phone" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Address
                    <textarea wire:model="profile.address" class="rounded-md border-slate-300"></textarea>
                </label>
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="grid gap-1 text-sm">Timezone
                        <input type="text" wire:model="profile.timezone" class="rounded-md border-slate-300">
                    </label>
                    <label class="grid gap-1 text-sm">Locale
                        <input type="text" wire:model="profile.locale" maxlength="2" class="rounded-md border-slate-300">
                    </label>
                    <label class="grid gap-1 text-sm">Currency
                        <input type="text" wire:model="profile.currency" maxlength="3" class="rounded-md border-slate-300">
                    </label>
                </div>
                <button type="submit" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white">Save profile</button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Academic session</h2>
            <form wire:submit="saveSession" class="mt-5 grid gap-4">
                <label class="grid gap-1 text-sm">Name<input type="text" wire:model="session.name" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Code<input type="text" wire:model="session.code" class="rounded-md border-slate-300"></label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="grid gap-1 text-sm">Starts<input type="date" wire:model="session.starts_on" class="rounded-md border-slate-300"></label>
                    <label class="grid gap-1 text-sm">Ends<input type="date" wire:model="session.ends_on" class="rounded-md border-slate-300"></label>
                </div>
                <label class="grid gap-1 text-sm">Status
                    <select wire:model="session.status" class="rounded-md border-slate-300">
                        <option value="draft">Draft</option>
                        <option value="active">Active</option>
                    </select>
                </label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="session.is_current"> Current session</label>
                @error('session.*')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <button type="submit" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white">Create session</button>
            </form>
            <ul class="mt-5 divide-y text-sm">
                @foreach ($sessions as $session)
                    <li wire:key="session-{{ $session->id }}" class="flex items-center justify-between py-2">
                        <span>{{ $session->name }} <span class="text-slate-500">({{ $session->code }})</span></span>
                        @if ($session->status !== 'archived')
                            <button type="button" wire:click="archiveSession({{ $session->id }})" class="text-red-700">Archive</button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Department</h2>
            <form wire:submit="saveDepartment" class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm">Name<input type="text" wire:model="department.name" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Code<input type="text" wire:model="department.code" class="rounded-md border-slate-300"></label>
                <button type="submit" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white sm:col-span-2">Create department</button>
            </form>
            @foreach ($departments as $department)
                <div wire:key="department-{{ $department->id }}" class="mt-3 flex items-center justify-between border-t pt-3 text-sm">
                    <span>{{ $department->name }} ({{ $department->code }})</span>
                    @if ($department->is_active)<button type="button" wire:click="archiveDepartment({{ $department->id }})" class="text-red-700">Archive</button>@endif
                </div>
            @endforeach
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Classroom</h2>
            <form wire:submit="saveClassroom" class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm">Name<input type="text" wire:model="classroom.name" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Code<input type="text" wire:model="classroom.code" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Capacity<input type="number" wire:model="classroom.capacity" min="1" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Location<input type="text" wire:model="classroom.location" class="rounded-md border-slate-300"></label>
                <button type="submit" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white sm:col-span-2">Create classroom</button>
            </form>
            @foreach ($classrooms as $classroom)
                <div wire:key="classroom-{{ $classroom->id }}" class="mt-3 flex items-center justify-between border-t pt-3 text-sm">
                    <span>{{ $classroom->name }} ({{ $classroom->code }})</span>
                    @if ($classroom->status !== 'archived')<button type="button" wire:click="archiveClassroom({{ $classroom->id }})" class="text-red-700">Archive</button>@endif
                </div>
            @endforeach
        </section>
    </div>

    @if (auth()->user()?->hasRole('Super Admin'))
        <section class="mt-8 rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Payment charges and VAT</h2>
            <p class="mt-1 text-sm text-slate-600">
                Gateway charge is calculated on the invoice amount after discounts. Gateway VAT is calculated on the gateway charge.
                Academy VAT is calculated on the configured profit percentage of the discounted invoice amount.
            </p>
            <form wire:submit="savePaymentSettings" class="mt-5 grid gap-4 sm:grid-cols-4">
                <label class="grid gap-1 text-sm">Gateway charge (%)
                    <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.gateway_charge_percentage" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Gateway VAT (%)
                    <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.gateway_vat_percentage" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Academy profit base (%)
                    <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.academy_profit_percentage" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm">Academy VAT (%)
                    <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.academy_vat_percentage" class="rounded-md border-slate-300">
                </label>
                @error('paymentSettings.*')<p class="text-sm text-red-700 sm:col-span-4">{{ $message }}</p>@enderror
                <button type="submit" class="w-fit rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white sm:col-span-4">Save payment settings</button>
            </form>
        </section>
    @endif

    <section class="mt-8 rounded-lg border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-semibold">Grading scale</h2>
        <form wire:submit="saveGradingScale" class="mt-5 grid gap-4">
            <div class="grid gap-4 sm:grid-cols-4">
                <label class="grid gap-1 text-sm">Name<input type="text" wire:model="gradingScale.name" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Code<input type="text" wire:model="gradingScale.code" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Minimum<input type="number" step="0.01" wire:model="gradingScale.minimum_score" class="rounded-md border-slate-300"></label>
                <label class="grid gap-1 text-sm">Maximum<input type="number" step="0.01" wire:model="gradingScale.maximum_score" class="rounded-md border-slate-300"></label>
            </div>
            @foreach ($gradingItems as $index => $item)
                <div wire:key="grade-{{ $index }}" class="grid gap-3 rounded-md border border-slate-200 p-3 sm:grid-cols-4">
                    <label class="grid gap-1 text-sm">Grade<input type="text" wire:model="gradingItems.{{ $index }}.grade" class="rounded-md border-slate-300"></label>
                    <label class="grid gap-1 text-sm">Minimum<input type="number" step="0.01" wire:model="gradingItems.{{ $index }}.minimum_score" class="rounded-md border-slate-300"></label>
                    <label class="grid gap-1 text-sm">Maximum<input type="number" step="0.01" wire:model="gradingItems.{{ $index }}.maximum_score" class="rounded-md border-slate-300"></label>
                    <label class="grid gap-1 text-sm">Remark<input type="text" wire:model="gradingItems.{{ $index }}.remark" class="rounded-md border-slate-300"></label>
                </div>
            @endforeach
            @error('grading_items')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <button type="submit" class="w-fit rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white">Save grading scale</button>
        </form>
    </section>
</div>
