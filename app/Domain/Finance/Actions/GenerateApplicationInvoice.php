<?php

namespace App\Domain\Finance\Actions;

use App\Models\Application;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateApplicationInvoice
{
    public function __construct(private readonly InvoiceCalculator $calculator) {}

    public function execute(
        User $actor,
        Application $application,
    ): Invoice {
        if ($application->user_id !== $actor->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $application): Invoice {
            $lockedApplication = Application::query()
                ->with(['family', 'programme', 'session'])
                ->lockForUpdate()
                ->findOrFail($application->id);

            $invoice = Invoice::query()
                ->where('application_id', $lockedApplication->id)
                ->where('invoice_type', 'application')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($invoice) {
                return $this->calculator->execute($invoice) ? $invoice->refresh() : $invoice;
            }

            $settings = PaymentSetting::query()->first();
            if (! $settings) {
                $settings = PaymentSetting::query()->create([
                    'gateway_charge_percentage' => '2.00',
                    'gateway_vat_percentage' => '7.50',
                    'academy_profit_percentage' => '20.00',
                    'academy_vat_percentage' => '7.50',
                ]);
            }

            $managedProfileId = $lockedApplication->applicant_profile_id;
            $invoice = Invoice::query()->create([
                'student_enrolment_id' => null,
                'application_id' => $lockedApplication->id,
                'applicant_profile_id' => $managedProfileId,
                'user_id' => $actor->id,
                'invoice_number' => 'INV-APP-'.now()->format('Y').'-'.Str::upper(Str::random(10)),
                'invoice_type' => 'application',
                'currency' => $lockedApplication->fee_currency,
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'gateway_charge_percentage' => $settings->gateway_charge_percentage,
                'gateway_vat_percentage' => $settings->gateway_vat_percentage,
                'academy_profit_percentage' => $settings->academy_profit_percentage,
                'academy_vat_percentage' => $settings->academy_vat_percentage,
                'total' => '0.00',
                'paid_amount' => '0.00',
                'balance' => '0.00',
                'status' => 'pending',
                'due_on' => now()->addDays(7)->toDateString(),
            ]);

            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'description' => $lockedApplication->family->name.' application fee',
                'fee_type' => 'application',
                'quantity' => '1',
                'unit_amount' => (string) $lockedApplication->application_fee,
                'line_total' => (string) $lockedApplication->application_fee,
            ]);

            $this->calculator->execute($invoice);

            return $invoice->refresh();
        });
    }
}
