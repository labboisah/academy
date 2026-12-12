<x-layouts.public title="Verify email">
    <section class="mx-auto max-w-md px-4 py-16">
        <h1 class="text-3xl font-bold">Verify your email</h1>
        <p class="mt-3 text-slate-600">Check your inbox for a verification link.</p>
        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="rounded-md bg-indigo-700 px-4 py-3 font-medium text-white">
                Resend verification email
            </button>
        </form>
    </section>
</x-layouts.public>
