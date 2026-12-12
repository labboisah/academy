<div class="rounded-lg border border-slate-200 bg-white p-6">
    @if (session('status'))
        <p class="mb-5 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @if ($reference)
        <p class="mb-5 rounded-md bg-indigo-50 p-3 text-sm text-indigo-900">Application reference: <strong>{{ $reference }}</strong></p>
    @endif

    <form wire:submit="submit" class="grid gap-5 sm:grid-cols-2">
        <label class="grid gap-1 text-sm">First name
            <input type="text" wire:model="form.first_name" class="rounded-md border-slate-300" required>
        </label>
        <label class="grid gap-1 text-sm">Last name
            <input type="text" wire:model="form.last_name" class="rounded-md border-slate-300" required>
        </label>
        <label class="grid gap-1 text-sm">Email
            <input type="email" wire:model="form.email" class="rounded-md border-slate-300" required>
        </label>
        <label class="grid gap-1 text-sm">Phone
            <input type="tel" wire:model="form.phone" class="rounded-md border-slate-300" required>
        </label>
        <label class="grid gap-1 text-sm">Date of birth
            <input type="date" wire:model="form.date_of_birth" class="rounded-md border-slate-300">
        </label>
        <label class="grid gap-1 text-sm">Programme
            <select wire:model="programme_id" class="rounded-md border-slate-300" required>
                <option value="">Select programme</option>
                @foreach ($programmes as $programme)
                    <option wire:key="programme-{{ $programme->id }}" value="{{ $programme->id }}">{{ $programme->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 text-sm sm:col-span-2">Academic session
            <select wire:model="academic_session_id" class="rounded-md border-slate-300" required>
                <option value="">Select session</option>
                @foreach ($sessions as $session)
                    <option wire:key="session-{{ $session->id }}" value="{{ $session->id }}">{{ $session->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 text-sm sm:col-span-2">Supporting document
            <input type="file" wire:model="document" accept=".pdf,.jpg,.jpeg,.png" class="rounded-md border-slate-300">
            <span class="text-xs text-slate-500">PDF, JPG or PNG, maximum 5 MB.</span>
        </label>
        <label class="grid gap-1 text-sm sm:col-span-2">Address
            <textarea wire:model="form.address" class="rounded-md border-slate-300"></textarea>
        </label>
        @error('form.*')<p class="text-sm text-red-700 sm:col-span-2">{{ $message }}</p>@enderror
        @error('document')<p class="text-sm text-red-700 sm:col-span-2">{{ $message }}</p>@enderror
        <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-indigo-700 px-4 py-3 font-medium text-white sm:col-span-2">
            <span wire:loading.remove>Submit application</span><span wire:loading>Submitting...</span>
        </button>
    </form>
</div>
