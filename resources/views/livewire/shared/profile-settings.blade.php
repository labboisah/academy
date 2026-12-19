<section class="mx-auto max-w-5xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
    <header class="space-y-2">
        <p class="text-sm font-semibold uppercase tracking-wide text-brand-red">Account settings</p>
        <h1 class="text-3xl font-bold text-brand-navy">My profile</h1>
        <p class="text-slate-600">Update the contact details and photo associated with your account.</p>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </p>
    @endif

    <form wire:submit="save" class="space-y-8">
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <section aria-labelledby="account-details-heading" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="space-y-1">
                    <h2 id="account-details-heading" class="text-xl font-semibold text-brand-navy">Account details</h2>
                    <p class="text-sm text-slate-600">Your name and contact details are used across the academy portal.</p>
                </div>

                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                    Full name
                    <input type="text" wire:model="name" autocomplete="name" required maxlength="255" class="mt-1">
                    @error('name')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                </label>

                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                    Email address
                    <input type="email" wire:model="email" autocomplete="email" required maxlength="255" class="mt-1">
                    @error('email')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                    <span class="font-normal text-slate-500">Changing your email requires your current password and verification.</span>
                    @if (! $user->hasVerifiedEmail())
                        <span class="font-normal text-amber-700">This email address is not verified.</span>
                    @endif
                </label>

                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                    Phone number
                    <input type="tel" wire:model="phone" autocomplete="tel" maxlength="30" placeholder="08012345678 or +2348012345678" class="mt-1">
                    @error('phone')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                    <span class="font-normal text-slate-500">Optional. Used for academy SMS notifications.</span>
                </label>

                <div class="grid gap-4 border-t border-slate-100 pt-5">
                    <div class="space-y-1">
                        <h3 class="font-semibold text-brand-navy">Change password</h3>
                        <p class="text-sm font-normal text-slate-600">Leave these fields blank to keep your current password.</p>
                    </div>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                        Current password
                        <input type="password" wire:model="currentPassword" autocomplete="current-password" class="mt-1">
                        @error('currentPassword')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                        New password
                        <input type="password" wire:model="password" autocomplete="new-password" minlength="8" class="mt-1">
                        @error('password')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                        Confirm new password
                        <input type="password" wire:model="passwordConfirmation" autocomplete="new-password" class="mt-1">
                        @error('passwordConfirmation')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            <section aria-labelledby="profile-photo-heading" class="grid content-start gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="space-y-1">
                    <h2 id="profile-photo-heading" class="text-xl font-semibold text-brand-navy">Profile photo</h2>
                    <p class="text-sm text-slate-600">This appears in your account menu.</p>
                </div>

                <div class="flex justify-center">
                    @if ($avatar
                        && in_array($avatar->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)
                        && ! $errors->has('avatar'))
                        <img src="{{ $avatar->temporaryUrl() }}" alt="Profile photo preview" class="size-28 rounded-full border border-slate-200 object-cover">
                    @elseif (filled($user->userProfile?->avatar_path))
                        <img src="{{ route('profile.avatar') }}" alt="Current profile photo" class="size-28 rounded-full border border-slate-200 object-cover">
                    @else
                        <span role="img" aria-label="Profile initials {{ $user->initials() }}" class="inline-flex size-28 items-center justify-center rounded-full border border-slate-200 bg-brand-navy text-3xl font-bold text-white">
                            {{ $user->initials() }}
                        </span>
                    @endif
                </div>

                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">
                    Choose a photo
                    <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp" class="mt-1 text-sm">
                    @error('avatar')<span class="font-normal text-brand-red" role="alert">{{ $message }}</span>@enderror
                    <span wire:loading wire:target="avatar" class="font-normal text-slate-500">Uploading photo...</span>
                    <span class="font-normal text-slate-500">JPG, PNG, or WebP; maximum 2 MB.</span>
                </label>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="save"
                class="inline-flex items-center justify-center rounded-lg bg-brand-red px-5 py-3 font-semibold text-white transition hover:bg-brand-red-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-red disabled:cursor-wait disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="save">Save changes</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>
</section>
