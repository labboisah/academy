<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
    <header class="grid gap-1">
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Configuration</p>
        <h1 class="text-3xl font-bold text-brand-navy">Payment charges</h1>
        <p class="text-sm text-slate-600">Configure the gateway charge and applicable VAT rates for new invoices.</p>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-semibold text-brand-navy">Charges and VAT</h2>
        <p class="mt-1 max-w-3xl text-sm text-slate-600">
            Gateway charge is calculated on the invoice amount after discounts. Gateway VAT is calculated on the gateway charge.
            Academy VAT is calculated on the configured profit percentage of the discounted invoice amount.
        </p>
        <form wire:submit="savePaymentSettings" class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="grid gap-1 text-sm">Gateway charge (%)
                <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.gateway_charge_percentage" class="rounded-md border-slate-300">
                @error('paymentSettings.gateway_charge_percentage')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Gateway VAT (%)
                <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.gateway_vat_percentage" class="rounded-md border-slate-300">
                @error('paymentSettings.gateway_vat_percentage')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Academy profit base (%)
                <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.academy_profit_percentage" class="rounded-md border-slate-300">
                @error('paymentSettings.academy_profit_percentage')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm">Academy VAT (%)
                <input type="number" step="0.01" min="0" max="100" wire:model="paymentSettings.academy_vat_percentage" class="rounded-md border-slate-300">
                @error('paymentSettings.academy_vat_percentage')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <button type="submit" class="w-fit rounded-md bg-brand-navy px-4 py-2 text-sm font-medium text-white sm:col-span-2" wire:loading.attr="disabled" wire:target="savePaymentSettings">
                Save payment charges
            </button>
        </form>
    </section>
</div>
