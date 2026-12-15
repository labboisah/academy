<section class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">Invoices</h1>
        <p class="mt-2 text-slate-600">Review invoices across the academy, create service invoices for enrolled students, and void eligible unpaid invoices.</p>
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
        <h2 class="text-xl font-semibold">Create a service invoice</h2>
        <p class="mt-1 text-sm text-slate-600">Configured transaction charges and taxes are snapshotted on the invoice.</p>
        <form wire:submit="createServiceInvoice" class="mt-5 grid gap-4 md:grid-cols-2">
            <label class="grid gap-1 text-sm font-medium md:col-span-2">Active student enrolment
                <input wire:model.live.debounce.300ms="studentSearch" type="search" placeholder="Search student name or student number" class="border-slate-300">
                <select wire:model="studentEnrolmentId" required class="border-slate-300">
                    <option value="">Select a matching enrolment</option>
                    @foreach ($activeEnrolments as $enrolment)
                        <option value="{{ $enrolment->id }}">{{ $enrolment->student->student_number }} — {{ $enrolment->student->user->name }} — {{ $enrolment->programme->name }} ({{ $enrolment->session->name }})</option>
                    @endforeach
                </select>
                @if ($activeEnrolments->isEmpty() && $studentSearch === '')
                    <span class="font-normal text-slate-500">There are no active student enrolments to invoice.</span>
                @elseif ($activeEnrolments->isEmpty())
                    <span class="font-normal text-slate-500">No active enrolment matches that search.</span>
                @elseif ($activeEnrolments->count() === 100)
                    <span class="font-normal text-slate-500">Search for a specific student to find older enrolments.</span>
                @endif
            </label>
            <label class="grid gap-1 text-sm font-medium md:col-span-2">Service description
                <input wire:model="description" maxlength="255" required class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Service amount
                <input wire:model="amount" type="number" min="0.01" step="0.01" max="9999999999999.99" required class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Due date (optional)
                <input wire:model="dueOn" type="date" class="border-slate-300">
            </label>
            <button type="submit" class="w-fit rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50" wire:loading.attr="disabled">Create invoice</button>
            <span wire:loading class="self-center text-sm text-slate-500">Creating invoice…</span>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-xl font-semibold">Void an unpaid invoice</h2>
        <p class="mt-1 text-sm text-slate-600">Application invoices, invoices with payments, and invoices with active provider checkouts cannot be voided. Paid status remains payment-derived.</p>
        <form wire:submit="voidInvoice" class="mt-5 grid gap-4 md:max-w-2xl">
            <label class="grid gap-1 text-sm font-medium">Eligible invoice
                <select wire:model="voidInvoiceId" required class="border-slate-300">
                    <option value="">Select an unpaid invoice</option>
                    @foreach ($voidableInvoices as $invoice)
                        <option value="{{ $invoice->id }}">{{ $invoice->invoice_number }} — {{ $invoice->studentEnrolment?->student?->user?->name }} — {{ $invoice->currency }} {{ $invoice->balance }}</option>
                    @endforeach
                </select>
                @if ($voidableInvoices->isEmpty())
                    <span class="font-normal text-slate-500">No invoices currently meet the voiding requirements.</span>
                @endif
            </label>
            <label class="grid gap-1 text-sm font-medium">Reason
                <textarea wire:model="voidReason" maxlength="1000" rows="2" required class="border-slate-300"></textarea>
            </label>
            <button type="submit" class="w-fit rounded-lg border border-red-300 px-4 py-2 font-semibold text-red-700 hover:bg-red-50 disabled:opacity-50" wire:loading.attr="disabled">Void invoice</button>
        </form>
    </section>

    <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <h2 class="p-6 text-xl font-semibold">Invoice register</h2>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <caption class="sr-only">All invoices, billed recipients, totals, outstanding balances and statuses</caption>
            <thead class="bg-slate-50 text-left">
                <tr>
                    <th scope="col" class="px-4 py-3">Invoice</th>
                    <th scope="col" class="px-4 py-3">Recipient</th>
                    <th scope="col" class="px-4 py-3">Service / type</th>
                    <th scope="col" class="px-4 py-3">Total</th>
                    <th scope="col" class="px-4 py-3">Paid</th>
                    <th scope="col" class="px-4 py-3">Balance</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Due</th>
                    <th scope="col" class="px-4 py-3">Void details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($invoices as $invoice)
                    @php($applicantName = trim(($invoice->applicant?->first_name ?? $invoice->application?->applicant?->first_name ?? '').' '.($invoice->applicant?->last_name ?? $invoice->application?->applicant?->last_name ?? '')))
                    @php($recipient = $invoice->studentEnrolment?->student?->user?->name ?? ($applicantName !== '' ? $applicantName : ($invoice->user?->name ?? 'Unknown recipient')))
                    <tr wire:key="admin-invoice-{{ $invoice->id }}">
                        <th scope="row" class="whitespace-nowrap px-4 py-3 font-medium">{{ $invoice->invoice_number }}</th>
                        <td class="px-4 py-3">{{ $recipient }}</td>
                        <td class="min-w-48 px-4 py-3">
                            {{ match ($invoice->invoice_type) { 'application' => 'Application fee', 'service' => 'Service', default => 'Tuition' } }}
                            @if ($invoice->invoice_type === 'service')
                                <span class="block text-xs text-slate-500">{{ $invoice->items->pluck('description')->implode(', ') }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->total }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->paid_amount }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->balance }}</td>
                        <td class="px-4 py-3">
                            <span class="{{ $invoice->status === 'void' ? 'font-medium text-red-700' : '' }}">{{ ucfirst($invoice->status) }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $invoice->due_on?->toDateString() ?? '—' }}</td>
                        <td class="min-w-52 px-4 py-3">
                            @if ($invoice->status === 'void')
                                <span>{{ $invoice->void_reason }}</span>
                                <span class="block text-xs text-slate-500">{{ $invoice->voided_at?->toDateString() }} — {{ $invoice->voider?->name }}</span>
                            @else
                                <span class="text-slate-500">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-slate-500" colspan="9">No invoices have been created.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $invoices->links() }}</div>
    </section>
</section>
