<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\PaymentSetting;
use Livewire\Component;

class PaymentChargesConfiguration extends Component
{
    public array $paymentSettings = [];

    public function mount(): void
    {
        $this->authorizeAccess();

        $settings = PaymentSetting::query()->first();
        $this->paymentSettings = $settings ? $settings->toArray() : [
            'gateway_charge_percentage' => '2.00',
            'gateway_vat_percentage' => '7.50',
            'academy_profit_percentage' => '20.00',
            'academy_vat_percentage' => '7.50',
        ];
    }

    public function savePaymentSettings(RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $data = $this->validate([
            'paymentSettings.gateway_charge_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentSettings.gateway_vat_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentSettings.academy_profit_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentSettings.academy_vat_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ])['paymentSettings'];

        $settings = PaymentSetting::query()->first() ?? new PaymentSetting;
        $settings->fill($data)->save();
        $activity->execute(auth()->user(), 'payment_settings.updated', $settings);
        session()->flash('status', 'Payment charge settings saved.');
    }

    public function render()
    {
        $this->authorizeAccess();

        return view('livewire.admin.payment-charges-configuration');
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        abort_unless($user?->hasPermissionTo('academics.configuration.manage'), 403);
        abort_unless($user?->hasRole('Super Admin'), 403);
    }
}
