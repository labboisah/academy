<x-layouts.public title="Invoice {{ $invoice->invoice_number }}">
    <style>
        @media print {
            html,
            body {
                background: #fff !important;
            }

            body > div > aside,
            .invoice-actions {
                display: none !important;
            }

            #main-content {
                grid-column: 1 / -1 !important;
            }

            .invoice-page {
                max-width: none !important;
                padding: 0 !important;
            }

            .invoice-document {
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
        }
    </style>

    <section class="invoice-page min-h-screen bg-slate-100 p-4 sm:p-10" aria-label="Invoice">
        <div class="invoice-actions mx-auto mb-4 flex max-w-4xl flex-wrap justify-end gap-3 print:hidden">
            <a href="{{ route('admissions.invoices') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-3 font-bold text-brand-navy">
                Back to invoices
            </a>
            <a href="{{ route('admissions.invoices.download', $invoice) }}" class="rounded-xl border border-brand-navy bg-white px-5 py-3 font-bold text-brand-navy">
                Download PDF
            </a>
            <button type="button" onclick="window.print()" class="rounded-xl bg-brand-navy px-5 py-3 font-bold text-white">
                Print / Save PDF
            </button>
            @if ($invoice->status !== 'paid' && $invoice->status !== 'void' && $invoice->application_id)
                <form method="POST" action="{{ route('admissions.invoices.payment', $invoice) }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-brand-red px-5 py-3 font-bold text-white">
                        Proceed to payment
                    </button>
                </form>
            @endif
        </div>

        @if (session('status'))
            <p class="mx-auto mb-4 max-w-4xl rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 print:hidden" role="status">
                {{ session('status') }}
            </p>
        @endif

        <article class="invoice-document mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-12">
            <header class="flex flex-col justify-between gap-6 border-b border-slate-200 pb-8 sm:flex-row">
                <div class="flex items-center gap-4">
                    <img
                        src="{{ asset('images/kernelbridge-academy-logo.jpg') }}"
                        alt=""
                        width="250"
                        height="198"
                        class="h-16 w-20 shrink-0 object-contain"
                    >
                    <div>
                        <p class="text-xl font-bold text-brand-navy">{{ config('academy.name') }}</p>
                        <p class="mt-1 text-sm text-slate-500">Official payment invoice</p>
                    </div>
                </div>
                <div class="sm:text-right">
                    <h1 class="text-2xl font-extrabold tracking-wide text-brand-navy">INVOICE</h1>
                    <p class="mt-1 font-semibold text-slate-700">{{ $invoice->invoice_number }}</p>
                    <p class="mt-2 text-sm text-slate-600">Issued {{ $invoice->created_at?->format('M j, Y') }}</p>
                    @if ($invoice->due_on)
                        <p class="text-sm text-slate-600">Due {{ $invoice->due_on->format('M j, Y') }}</p>
                    @endif
                    <span class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide
                        {{ $invoice->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($invoice->status === 'overdue' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $invoice->status }}
                    </span>
                </div>
            </header>

            <section class="my-8 grid gap-8 sm:grid-cols-2" aria-label="Invoice recipient and programme">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Bill to</p>
                    <h2 class="mt-2 text-xl font-bold text-slate-900">
                        {{ $invoice->applicant?->first_name ?? $invoice->studentEnrolment?->student?->user?->name }}
                        {{ $invoice->applicant?->last_name }}
                    </h2>
                    @if ($invoice->applicant?->email)
                        <p class="mt-1 text-sm text-slate-600">{{ $invoice->applicant->email }}</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-600">
                        {{ match ($invoice->invoice_type) { 'application' => 'Application fee', 'service' => 'Service fee', default => 'Tuition fee' } }}
                    </p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Programme and session</p>
                    <p class="mt-2 font-semibold text-slate-900">
                        {{ $invoice->application?->programme?->name ?? $invoice->studentEnrolment?->programme?->name ?? 'Academy programme' }}
                    </p>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $invoice->application?->session?->name ?? $invoice->studentEnrolment?->session?->name }}
                    </p>
                    @if ($invoice->application?->family?->name)
                        <p class="mt-1 text-sm text-slate-600">{{ $invoice->application->family->name }}</p>
                    @endif
                </div>
            </section>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <caption class="sr-only">Invoice items</caption>
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr class="border-y border-slate-200">
                            <th scope="col" class="px-3 py-3">Description</th>
                            <th scope="col" class="px-3 py-3 text-center">Quantity</th>
                            <th scope="col" class="px-3 py-3 text-right">Unit price</th>
                            <th scope="col" class="px-3 py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $item)
                            <tr wire:key="invoice-item-{{ $item->id }}" class="border-b border-slate-100">
                                <td class="px-3 py-4 font-medium text-slate-800">{{ $item->description }}</td>
                                <td class="px-3 py-4 text-center text-slate-600">{{ $item->quantity }}</td>
                                <td class="whitespace-nowrap px-3 py-4 text-right text-slate-600">{{ $invoice->currency }} {{ $item->unit_amount }}</td>
                                <td class="whitespace-nowrap px-3 py-4 text-right font-semibold text-slate-900">{{ $invoice->currency }} {{ $item->line_total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <dl class="ml-auto mt-8 grid w-full max-w-sm gap-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-600">Subtotal</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->subtotal }}</dd></div>
                @if ($invoice->discount_total !== '0.00')
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Discount</dt><dd class="font-medium">-{{ $invoice->currency }} {{ $invoice->discount_total }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-slate-600">Transaction charges</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->transaction_charges }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-600">VAT ({{ rtrim(rtrim((string) $invoice->academy_vat_percentage, '0'), '.') }}%)</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->academy_vat }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-4 text-lg">
                    <dt class="font-bold text-brand-navy">Total payable</dt>
                    <dd class="font-bold text-brand-navy">{{ $invoice->currency }} {{ $invoice->total }}</dd>
                </div>
                <div class="flex justify-between gap-4"><dt class="text-slate-600">Amount paid</dt><dd class="font-medium">{{ $invoice->currency }} {{ $invoice->paid_amount }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-xl font-extrabold">
                    <dt class="text-brand-navy">Balance due</dt>
                    <dd class="text-brand-navy">{{ $invoice->currency }} {{ $invoice->balance }}</dd>
                </div>
            </dl>

            <footer class="mt-12 border-t border-slate-200 pt-5 text-center text-sm text-slate-500">
                Thank you for choosing {{ config('academy.name') }}.
            </footer>
        </article>
    </section>
</x-layouts.public>
