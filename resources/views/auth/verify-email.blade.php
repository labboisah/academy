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
        @if (session('status') === 'verification-link-failed')
            <p class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">
                A temporary network or mail-service issue prevented the verification email from being sent. Check your connection and try again.
            </p>
        @endif
        <div x-data="verificationEmailForm">
            <p x-cloak x-show="error" x-text="error" class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert"></p>
            <p x-cloak x-show="success" x-text="success" class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status"></p>
        <form method="POST" action="{{ route('verification.send') }}" class="mt-6" @submit="submit($event)">
            @csrf
            <button type="submit" class="rounded-md bg-indigo-700 px-4 py-3 font-medium text-white disabled:cursor-not-allowed disabled:opacity-60" :disabled="sending" :aria-busy="sending">
                <span x-show="!sending">Resend verification email</span>
                <span x-cloak x-show="sending">Sending...</span>
            </button>
        </form>
        </div>
    </section>
</x-layouts.public>
