<div class="mx-auto max-w-md px-4 py-16">
    <h1 class="text-3xl font-bold">Reset password</h1>
    <form wire:submit="sendResetLink" class="mt-8 space-y-5">
        <div>
            <label for="email" class="block text-sm font-medium">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="email"
                class="mt-2 w-full rounded-md border-slate-300" required>
            @error('email')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        @if ($status)
            <p class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ $status }}</p>
        @endif
        <button type="submit" wire:loading.attr="disabled"
            class="w-full rounded-md bg-indigo-700 px-4 py-3 font-medium text-white">
            Send reset link
        </button>
    </form>
</div>
