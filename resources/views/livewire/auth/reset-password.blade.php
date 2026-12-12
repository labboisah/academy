<div class="mx-auto max-w-md px-4 py-16">
    <h1 class="text-3xl font-bold">Choose a new password</h1>
    <form wire:submit="resetPassword" class="mt-8 space-y-5">
        <div>
            <label for="email" class="block text-sm font-medium">Email</label>
            <input id="email" type="email" wire:model="email" class="mt-2 w-full rounded-md border-slate-300" required>
            @error('email')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium">New password</label>
            <input id="password" type="password" wire:model="password" class="mt-2 w-full rounded-md border-slate-300" required>
            @error('password')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium">Confirm password</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" class="mt-2 w-full rounded-md border-slate-300" required>
        </div>
        <button type="submit" class="w-full rounded-md bg-indigo-700 px-4 py-3 font-medium text-white">
            Reset password
        </button>
    </form>
</div>
