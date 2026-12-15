<x-layouts.public title="My invoices">
    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Finance</p>
                <h1 class="mt-1 text-3xl font-bold text-brand-navy">My invoices</h1>
            </div>
            <a href="{{ route('admissions.applications') }}" class="rounded-lg border border-brand-navy px-4 py-2 font-semibold text-brand-navy">My applications</a>
        </div>

        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Application, tuition and service invoices</caption>
                <thead class="bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Invoice</th>
                        <th scope="col" class="px-4 py-3">Programme</th>
                        <th scope="col" class="px-4 py-3">Subtotal</th>
                        <th scope="col" class="px-4 py-3">Transaction charges</th>
                        <th scope="col" class="px-4 py-3">VAT (7.5%)</th>
                        <th scope="col" class="px-4 py-3">Total</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($invoices as $invoice)
                        <tr wire:key="invoice-list-{{ $invoice->id }}">
                            <th scope="row" class="px-4 py-3 font-medium text-brand-navy">
                                {{ $invoice->invoice_number }}
                                <span class="block text-xs font-normal text-slate-500">{{ match ($invoice->invoice_type) { 'application' => 'Application fee', 'service' => 'Service fee', default => 'Tuition fee' } }}</span>
                            </th>
                            <td class="px-4 py-3">{{ $invoice->application?->programme?->name ?? $invoice->studentEnrolment?->programme?->name ?? 'Academy programme' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->subtotal }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->transaction_charges }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->academy_vat }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ $invoice->currency }} {{ $invoice->total }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-1 text-xs font-semibold
                                    {{ $invoice->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($invoice->status === 'overdue' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst($invoice->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admissions.invoices.show', $invoice) }}" class="rounded-md border border-brand-navy px-3 py-2 font-medium text-brand-navy">View</a>
                                    <a href="{{ route('admissions.invoices.download', $invoice) }}" class="rounded-md border border-slate-300 px-3 py-2 font-medium text-slate-700">Download</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-600">No invoices have been generated.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $invoices->links() }}</div>
    </section>
</x-layouts.public>
