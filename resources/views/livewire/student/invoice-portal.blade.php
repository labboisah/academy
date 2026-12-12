<div class="mx-auto max-w-7xl px-4 py-10">
    <h1 class="text-3xl font-bold">My invoices</h1>

    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @error('invoice')
        <p class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>
    @enderror

    @if ($invoices->isEmpty())
        <p class="mt-6 rounded-lg border border-slate-200 bg-white p-6 text-slate-600">
            You do not have any invoices yet.
        </p>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Your invoices, outstanding balances, and payment receipts</caption>
                <thead class="bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Invoice</th>
                        <th scope="col" class="px-4 py-3">Total</th>
                        <th scope="col" class="px-4 py-3">Balance</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($invoices as $invoice)
                        <tr wire:key="invoice-{{ $invoice->id }}">
                            <th scope="row" class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">
                                {{ $invoice->invoice_number }}
                            </th>
                            <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->total }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $invoice->currency }} {{ $invoice->balance }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ ucfirst($invoice->status) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($invoice->balance !== '0.00')
                                    <form method="POST" action="{{ route('student.invoices.checkout', $invoice) }}">
                                        @csrf
                                        <button type="submit" class="rounded-md bg-indigo-700 px-3 py-2 font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
                                            Pay invoice
                                        </button>
                                    </form>
                                @endif
                                @foreach ($invoice->payments as $payment)
                                    <a class="ml-2 inline-block rounded-md border border-slate-300 px-3 py-2 font-medium text-indigo-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700"
                                        href="{{ route('student.payments.receipt', $payment) }}">
                                        Receipt {{ $payment->provider_reference }}
                                    </a>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $invoices->links() }}</div>
    @endif
</div>
