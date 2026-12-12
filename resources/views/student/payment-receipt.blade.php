<x-layouts.public title="Payment receipt">
    <main class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="text-3xl font-bold">Payment receipt</h1>
        <section class="mt-6 rounded-lg border border-slate-200 bg-white p-6">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-slate-600">Receipt reference</dt>
                    <dd class="font-medium">{{ $payment->provider_reference }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Payment date</dt>
                    <dd class="font-medium">{{ $payment->updated_at->format('j M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Invoice</dt>
                    <dd class="font-medium">{{ $payment->invoice->invoice_number }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Amount paid</dt>
                    <dd class="font-medium">{{ $payment->currency }} {{ $payment->amount }}</dd>
                </div>
            </dl>
            <h2 class="mt-8 text-lg font-semibold">Invoice items</h2>
            <ul class="mt-3 divide-y divide-slate-200">
                @foreach ($payment->invoice->items as $item)
                    <li wire:key="receipt-item-{{ $item->id }}" class="flex justify-between gap-4 py-3">
                        <span>{{ $item->description }}</span>
                        <span class="whitespace-nowrap">{{ $payment->currency }} {{ $item->line_total }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-right font-semibold">
                Invoice total: {{ $payment->currency }} {{ $payment->invoice->total }}
            </p>
            <p class="mt-2 text-right text-sm text-slate-600">
                Remaining balance: {{ $payment->currency }} {{ $payment->invoice->balance }}
            </p>
        </section>
        <a class="mt-6 inline-block font-medium text-indigo-700 underline" href="{{ route('student.finance') }}">
            Return to invoices
        </a>
    </main>
</x-layouts.public>
