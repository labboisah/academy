<div>
    <div class="text-center">
        <img
            src="{{ asset('images/kernelbridge-academy-logo.jpg') }}"
            alt=""
            width="250"
            height="198"
            class="mx-auto h-16 w-20 object-contain"
        >
        <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-brand-red">Academy portal</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight text-brand-navy">Welcome back</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Sign in to continue to your learning and academy services.</p>
    </div>

    <form wire:submit="login" class="mt-8 space-y-5">
        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700">Email address</label>
            <input
                id="email"
                type="email"
                wire:model="email"
                autocomplete="username"
                placeholder="you@example.com"
                class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-brand-ink shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-4 focus:ring-brand-navy/10"
                required
            >
            @error('email')
                <p class="mt-2 text-sm text-brand-red" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="current-password"
                placeholder="Enter your password"
                class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-brand-ink shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:ring-4 focus:ring-brand-navy/10"
                required
            >
            @error('password')
                <p class="mt-2 text-sm text-brand-red" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember" class="flex items-center gap-2 text-sm text-slate-600">
                <input
                    id="remember"
                    type="checkbox"
                    wire:model="remember"
                    class="size-4 rounded border border-slate-300 bg-white text-brand-navy focus:ring-brand-navy"
                >
                Remember me
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-navy transition hover:text-brand-red">Forgot password?</a>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="flex w-full items-center justify-center rounded-xl bg-brand-navy px-4 py-3.5 font-bold text-white shadow-sm transition hover:bg-brand-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy disabled:cursor-not-allowed disabled:opacity-70"
        >
            <span wire:loading.remove>Sign in</span>
            <span wire:loading>Signing in...</span>
        </button>
    </form>
</div>
