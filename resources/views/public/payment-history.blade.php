<x-layouts.public title="Payment history">
    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Admissions</p>
                <h1 class="mt-1 text-3xl font-bold text-brand-navy">Payment history</h1>
                @if (session('managed_applicant_profile_id'))
                    @php($activeChild = \App\Models\ApplicantProfile::whereKey((int) session('managed_applicant_profile_id'))->where('guardian_user_id', auth()->id())->where('is_managed', true)->first())
                    @if ($activeChild)
                        <p class="mt-2 text-sm font-semibold text-emerald-700">Payments for {{ $activeChild->first_name }} {{ $activeChild->last_name }}</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-slate-600">Payments for my own account</p>
                @endif
            </div>
            <a href="{{ route('admissions.applications') }}" class="rounded-lg border border-brand-navy px-4 py-2 font-semibold text-brand-navy">My applications</a>
        </div>

        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Application payment history</caption>
                <thead class="bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Application</th>
                        <th scope="col" class="px-4 py-3">Candidate</th>
                        <th scope="col" class="px-4 py-3">Reference</th>
                        <th scope="col" class="px-4 py-3">Amount</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Date</th>
                        <th scope="col" class="px-4 py-3">Provider</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($payments as $payment)
                        <tr wire:key="payment-history-{{ $payment->id }}">
                            <th scope="row" class="px-4 py-3 font-medium text-brand-navy">
                                {{ $payment->application->reference }}
                                <span class="block text-xs font-normal text-slate-500">{{ $payment->application->programme->name }}</span>
                            </th>
                            <td class="px-4 py-3">
                                {{ $payment->application->applicant?->first_name }} {{ $payment->application->applicant?->last_name }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $payment->provider_reference }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $payment->currency }} {{ $payment->amount }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-1 text-xs font-semibold
                                    {{ $payment->status === 'successful' ? 'bg-emerald-100 text-emerald-800' : ($payment->status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $payment->created_at->format('j M Y, H:i') }}</td>
                            <td class="px-4 py-3">{{ ucfirst($payment->provider) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-600">No application payments have been recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $payments->links() }}</div>
    </section>
</x-layouts.public>
