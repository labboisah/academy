<x-layouts.public title="My applications">
    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Admissions</p>
                <h1 class="mt-1 text-3xl font-bold text-brand-navy">My applications</h1>
                @if (session('managed_applicant_profile_id'))
                    @php($activeChild = \App\Models\ApplicantProfile::whereKey((int) session('managed_applicant_profile_id'))->where('guardian_user_id', auth()->id())->where('is_managed', true)->first())
                    @if ($activeChild)
                        <p class="mt-2 text-sm font-semibold text-emerald-700">Viewing applications for {{ $activeChild->first_name }} {{ $activeChild->last_name }}</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-slate-600">Viewing applications for my own account</p>
                @endif
            </div>
            <a href="{{ route('admissions.apply') }}" class="rounded-lg bg-brand-navy px-4 py-2 font-semibold text-white">Apply to another programme</a>
            <a href="{{ route('admissions.payments') }}" class="rounded-lg border border-brand-navy px-4 py-2 font-semibold text-brand-navy">Payment history</a>
            <a href="{{ route('admissions.invoices') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700">My invoices</a>
        </div>

        @if (session('status'))
            <p class="mt-5 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif

        <div class="mt-6 grid gap-4">
            @forelse ($applications as $application)
                @php($latestPayment = $application->payments->sortByDesc('id')->first())
                <article wire:key="candidate-application-{{ $application->id }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $application->reference }}</p>
                            <h2 class="mt-1 text-xl font-semibold text-brand-navy">{{ $application->programme->name }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $application->family->name }} · {{ $application->session->name }}</p>
                            <p class="mt-2 text-sm">Status: <strong>{{ $application->status }}</strong></p>
                            @if ($latestPayment)
                                <p class="mt-1 text-sm text-slate-600">Application fee payment: {{ ucfirst($latestPayment->status) }}</p>
                                @php($instruction = data_get($latestPayment->provider_metadata, 'next_action.payment_instruction'))
                                @if ($latestPayment->status === 'pending' && is_array($instruction))
                                    <div class="mt-3 rounded-md bg-amber-50 p-3 text-sm text-amber-950">
                                        <p>{{ $instruction['note'] ?? 'Follow the payment instructions to complete your transaction.' }}</p>
                                        @if (! empty($instruction['account_number']))
                                            <p class="mt-1">Bank: {{ $instruction['account_bank_name'] ?? 'Flutterwave MFB' }}</p>
                                            <p>Account number: <span class="font-mono">{{ $instruction['account_number'] }}</span></p>
                                            @if (! empty($instruction['expires_at']))
                                                <p>Account expiry: {{ $instruction['expires_at'] }}</p>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($application->status === 'Awaiting Payment')
                                <a href="{{ route('admissions.apply', ['application' => $application->id]) }}" class="rounded-lg bg-brand-navy px-4 py-2 text-sm font-semibold text-white">Continue payment setup</a>
                            @elseif ($application->status === 'In Progress')
                                <a href="{{ route('admissions.application.edit', $application) }}" class="rounded-lg bg-brand-navy px-4 py-2 text-sm font-semibold text-white">Continue application</a>
                            @endif
                            @if ($application->submitted_at)
                                <a href="{{ route('admissions.application.acknowledgement', $application) }}" class="rounded-lg border border-brand-navy px-4 py-2 text-sm font-semibold text-brand-navy">Download acknowledgement</a>
                            @endif
                            <a href="{{ route('admissions.application-status', $application->reference) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">View status</a>
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-600">You have not started an application yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $applications->links() }}</div>
    </section>
</x-layouts.public>
