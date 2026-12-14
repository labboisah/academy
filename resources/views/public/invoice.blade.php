<x-layouts.public title="Invoice {{ $invoice->invoice_number }}">
    <section class="mx-auto max-w-4xl px-4 py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Invoice</p>
                <h1 class="mt-1 text-3xl font-bold text-brand-navy">{{ $invoice->invoice_number }}</h1>
                <p class="mt-2 text-sm text-slate-600">Status: <strong>{{ ucfirst($invoice->status) }}</strong></p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admissions.invoices') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold">Invoice history</a>
                <a href="{{ route('admissions.invoices.download', $invoice) }}" class="rounded-lg border border-brand-navy px-4 py-2 font-semibold text-brand-navy">Download PDF</a>
            </div>
        </div>

        @if (session('status'))
            <p class="mt-5 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif

        <div class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-6 border-b border-slate-200 pb-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Candidate</p>
                    <p class="mt-1 font-semibold text-brand-navy">
                        {{ $invoice->applicant?->first_name ?? $invoice->studentEnrolment?->student?->user?->name }}
                        {{ $invoice->applicant?->last_name }}
                    </p>
                    <p class="text-sm text-slate-600">{{ $invoice->application?->family?->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Programme and session</p>
                    <p class="mt-1 font-semibold text-brand-navy">
                        {{ $invoice->application?->programme?->name ?? $invoice->studentEnrolment?->programme?->name ?? 'Academy programme' }}
                    </p>
                    <p class="text-sm text-slate-600">
                        {{ $invoice->application?->session?->name ?? $invoice->studentEnrolment?->session?->name }}
                    </p>
                </div>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th scope="col" class="py-3">Description</th>
                            <th scope="col" class="py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $item)
                            <tr wire:key="invoice-item-{{ $item->id }}" class="border-b border-slate-100">
                                <td class="py-3">{{ $item->description }}</td>
                                <td class="py-3 text-right">{{ $invoice->currency }} {{ $item->line_total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <dl class="mt-6 grid gap-3 sm:ml-auto sm:max-w-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-600">Subtotal</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->subtotal }}</dd></div>
                @if ($invoice->discount_total !== '0.00')
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Discount</dt><dd class="font-medium">-{{ $invoice->currency }} {{ $invoice->discount_total }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-slate-600">Transaction charges</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->transaction_charges }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-600">VAT ({{ rtrim(rtrim((string) $invoice->academy_vat_percentage, '0'), '.') }}%)</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->academy_vat }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-4 text-lg"><dt class="font-bold text-brand-navy">Total payable</dt><dd class="font-bold text-brand-navy">{{ $invoice->currency }} {{ $invoice->total }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-600">Balance</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->balance }}</dd></div>
            </dl>

            @if ($invoice->status !== 'paid' && $invoice->application_id)
                <form method="POST" action="{{ route('admissions.invoices.payment', $invoice) }}" class="mt-8">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-brand-navy px-5 py-3 font-bold text-white sm:w-auto">
                        Proceed to payment
                    </button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.public>
