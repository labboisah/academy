<section class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">Payments</h1>
        <p class="mt-2 text-slate-600">Review payment details across the academy and record separately verified offline payments.</p>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
            <p class="font-medium">The operation could not be completed.</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-xl font-semibold">Record a manual payment</h2>
        <p class="mt-1 text-sm text-slate-600">This creates a separate payment record and applies it to an outstanding invoice. Existing provider checkouts are preserved.</p>
        <form wire:submit="recordManualPayment" class="mt-5 grid gap-4 md:grid-cols-2">
            <label class="grid gap-1 text-sm font-medium">Invoice
                <input wire:model.live.debounce.300ms="invoiceSearch" type="search" placeholder="Search invoice number, student number or recipient" class="border-slate-300">
                <select wire:model="invoiceId" required class="border-slate-300">
                    <option value="">Select a matching outstanding invoice</option>
                    @foreach ($outstandingInvoices as $invoice)
                        @php($studentName = $invoice->studentEnrolment?->student?->user?->name)
                        @php($applicant = $invoice->application?->applicant ?? $invoice->applicant)
                        @php($applicantName = trim(($applicant?->first_name ?? '').' '.($applicant?->last_name ?? '')))
                        @php($recipient = $studentName ?? ($applicantName !== '' ? $applicantName : ($invoice->user?->name ?? 'Unknown recipient')))
                        <option value="{{ $invoice->id }}">{{ $invoice->invoice_number }} — {{ trim($recipient) }} — {{ $invoice->currency }} {{ $invoice->balance }}</option>
                    @endforeach
                </select>
                @if ($outstandingInvoices->isEmpty() && $invoiceSearch === '')
                    <span class="font-normal text-slate-500">There are no outstanding invoices available.</span>
                @elseif ($outstandingInvoices->isEmpty())
                    <span class="font-normal text-slate-500">No outstanding invoice matches that search.</span>
                @elseif ($outstandingInvoices->count() === 100)
                    <span class="font-normal text-slate-500">Search for a specific invoice or recipient to find older records.</span>
                @endif
            </label>
            <label class="grid gap-1 text-sm font-medium">Amount received
                <input wire:model="amount" type="number" min="0.01" step="0.01" max="9999999999999.99" required class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Payment method
                <select wire:model="method" required class="border-slate-300">
                    <option value="">Select method</option>
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank transfer</option>
                    <option value="pos">POS</option>
                    <option value="cheque">Cheque</option>
                    <option value="other">Other</option>
                </select>
            </label>
            <label class="grid gap-1 text-sm font-medium">Receipt / transaction reference
                <input wire:model="reference" maxlength="80" required class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Date received
                <input wire:model="receivedAt" type="date" max="{{ now()->toDateString() }}" required class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium md:col-span-2">Notes (optional)
                <textarea wire:model="notes" maxlength="1000" rows="2" class="border-slate-300"></textarea>
            </label>
            <button type="submit" class="w-fit rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50" wire:loading.attr="disabled">Record payment</button>
            <span wire:loading class="self-center text-sm text-slate-500">Recording payment…</span>
        </form>
    </section>

    <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <h2 class="p-6 text-xl font-semibold">Payment register</h2>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <caption class="sr-only">Payment amounts, status, payer, reference and related invoice</caption>
            <thead class="bg-slate-50 text-left">
                <tr>
                    <th scope="col" class="px-4 py-3">Payment</th>
                    <th scope="col" class="px-4 py-3">Payer</th>
                    <th scope="col" class="px-4 py-3">Invoice</th>
                    <th scope="col" class="px-4 py-3">Method / provider</th>
                    <th scope="col" class="px-4 py-3">Reference</th>
                    <th scope="col" class="px-4 py-3">Amount</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Received / created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $payment)
                    @php($applicantName = trim(($payment->application?->applicant?->first_name ?? $payment->invoice?->applicant?->first_name ?? '').' '.($payment->application?->applicant?->last_name ?? $payment->invoice?->applicant?->last_name ?? '')))
                    @php($payer = $payment->studentEnrolment?->student?->user?->name ?? ($applicantName !== '' ? $applicantName : ($payment->application?->user?->name ?? $payment->invoice?->user?->name ?? 'Unknown recipient')))
                    @php($manualDetails = data_get($payment->provider_metadata, 'manual_payment', []))
                    <tr wire:key="payment-row-{{ $payment->id }}">
                        <th scope="row" class="whitespace-nowrap px-4 py-3 font-medium">{{ $payment->id }}</th>
                        <td class="px-4 py-3">{{ $payer }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $payment->invoice?->invoice_number ?? 'Not linked' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ is_array($manualDetails) ? str($manualDetails['method'] ?? $payment->provider)->replace('_', ' ')->title() : str($payment->provider)->title() }}</td>
                        <td class="px-4 py-3">{{ $payment->provider_reference ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $payment->currency }} {{ $payment->amount }}</td>
                        <td class="px-4 py-3">{{ ucfirst($payment->status) }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ data_get($manualDetails, 'received_at') ?? $payment->created_at->toDateString() }}
                            @if (data_get($manualDetails, 'notes'))
                                <span class="block max-w-xs whitespace-normal text-xs text-slate-500">{{ data_get($manualDetails, 'notes') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-slate-500" colspan="8">No payments have been recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $payments->links() }}</div>
    </section>
</section>
