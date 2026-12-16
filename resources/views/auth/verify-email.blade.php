<x-layouts.public title="Verify email">
    <section class="mx-auto max-w-md px-4 py-16">
        <h1 class="text-3xl font-bold">Verify your email</h1>
        <p class="mt-3 text-slate-600">
            We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.
            Verify your email to continue to your application.
        </p>
        @if (session('status') === 'verification-link-sent')
            <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
                A new verification link has been sent to your email address.
            </p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="rounded-md bg-indigo-700 px-4 py-3 font-medium text-white">
                Resend verification email
            </button>
        </form>
    </section>
</x-layouts.public>
