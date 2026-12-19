<div>
    <div class="text-center">
        <img src="{{ asset('images/kernelbridge-academy-logo.jpg') }}" alt="" width="250" height="198" class="mx-auto h-16 w-20 object-contain">
        <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-brand-red">Academy portal</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight text-brand-navy">Create your applicant account</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Use this account to apply, save drafts and access your acknowledgement slips.</p>
    </div>

    <form wire:submit="register" class="mt-8 grid gap-5">
        <label class="grid gap-1 text-sm font-semibold text-slate-700">First name
            <input type="text" wire:model="firstName" autocomplete="given-name" required class="mt-1">
            @error('firstName')<span class="text-sm text-brand-red" role="alert">{{ $message }}</span>@enderror
        </label>
        <label class="grid gap-1 text-sm font-semibold text-slate-700">Last name
            <input type="text" wire:model="lastName" autocomplete="family-name" required class="mt-1">
            @error('lastName')<span class="text-sm text-brand-red" role="alert">{{ $message }}</span>@enderror
        </label>
        <label class="grid gap-1 text-sm font-semibold text-slate-700">Email address
            <input type="email" wire:model="email" autocomplete="email" required class="mt-1">
            @error('email')<span class="text-sm text-brand-red" role="alert">{{ $message }}</span>@enderror
        </label>
        <label class="grid gap-1 text-sm font-semibold text-slate-700">Phone number
            <input type="tel" wire:model="phone" autocomplete="tel" placeholder="08012345678 or +2348012345678" required class="mt-1">
            @error('phone')<span class="text-sm text-brand-red" role="alert">{{ $message }}</span>@enderror
        </label>
        <label class="grid gap-1 text-sm font-semibold text-slate-700">Password
            <input type="password" wire:model="password" autocomplete="new-password" minlength="8" required class="mt-1">
            @error('password')<span class="text-sm text-brand-red" role="alert">{{ $message }}</span>@enderror
        </label>
        <label class="grid gap-1 text-sm font-semibold text-slate-700">Confirm password
            <input type="password" wire:model="passwordConfirmation" autocomplete="new-password" required class="mt-1">
            @error('passwordConfirmation')<span class="text-sm text-brand-red" role="alert">{{ $message }}</span>@enderror
        </label>
        <button type="submit" wire:loading.attr="disabled" wire:target="register" class="flex w-full items-center justify-center rounded-xl bg-brand-navy px-4 py-3.5 font-bold text-white disabled:cursor-not-allowed disabled:opacity-70">
            <span wire:loading.remove wire:target="register">Create account</span>
            <span wire:loading wire:target="register">Creating account…</span>
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-brand-navy">Sign in</a>
    </p>
</div>
