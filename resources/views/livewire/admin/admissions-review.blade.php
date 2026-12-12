<div class="mx-auto max-w-7xl px-4 py-10">
    <h1 class="text-3xl font-bold">Admissions review</h1>
    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left">Reference</th>
                    <th class="px-4 py-3 text-left">Applicant</th>
                    <th class="px-4 py-3 text-left">Programme</th>
                    <th class="px-4 py-3 text-left">Session</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($applications as $application)
                    <tr wire:key="application-{{ $application->id }}">
                        <td class="px-4 py-3">{{ $application->reference }}</td>
                        <td class="px-4 py-3">{{ $application->applicant->first_name }} {{ $application->applicant->last_name }}</td>
                        <td class="px-4 py-3">{{ $application->programme->name }}</td>
                        <td class="px-4 py-3">{{ $application->session->name }}</td>
                        <td class="px-4 py-3">{{ $application->status }}</td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="$set('applicationId', {{ $application->id }})" class="text-indigo-700">Select</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No applications.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($applicationId)
        <div class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="font-semibold">Application #{{ $applicationId }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <label class="grid gap-1 text-sm">Status
                    <select wire:model="actionStatus" class="rounded-md border-slate-300">
                        <option value="">Select</option>
                        <option value="Under Review">Under Review</option>
                        <option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </label>
                <label class="grid gap-1 text-sm sm:col-span-2">Reason
                    <input type="text" wire:model="reason" class="rounded-md border-slate-300">
                </label>
            </div>
            @error('actionStatus')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            @error('reason')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            <div class="mt-4 flex flex-wrap gap-3">
                <button type="button" wire:click="transition" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white">Update status</button>
                <button type="button" wire:click="convert" class="rounded-md border border-indigo-700 px-4 py-2 text-sm text-indigo-700">Convert to student</button>
            </div>
        </div>
    @endif
</div>
