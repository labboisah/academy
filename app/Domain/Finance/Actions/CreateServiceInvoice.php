<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentSetting;
use App\Models\StudentEnrolment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateServiceInvoice
{
    public function __construct(
        private readonly InvoiceCalculator $calculator,
        private readonly RecordActivity $activity,
    ) {}

    public function execute(
        User $actor,
        StudentEnrolment $enrolment,
        string $description,
        string $amount,
        ?string $dueOn = null,
    ): Invoice {
        if (! $actor->hasPermissionTo('finance.invoices.manage')) {
            throw new AuthorizationException;
        }

        $validated = validator([
            'description' => $description,
            'amount' => $amount,
            'dueOn' => $dueOn,
        ], [
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'dueOn' => ['nullable', 'date'],
        ])->validate();

        return DB::transaction(function () use ($actor, $enrolment, $validated): Invoice {
            $lockedEnrolment = StudentEnrolment::query()->lockForUpdate()->findOrFail($enrolment->id);
            if ($lockedEnrolment->status !== 'active') {
                throw ValidationException::withMessages([
                    'studentEnrolmentId' => 'Service invoices can only be created for active student enrolments.',
                ]);
            }

            $settings = PaymentSetting::query()->firstOrCreate([], [
                'gateway_charge_percentage' => '2.00',
                'gateway_vat_percentage' => '7.50',
                'academy_profit_percentage' => '20.00',
                'academy_vat_percentage' => '7.50',
            ]);
            $amount = BigDecimal::of($validated['amount'])->toScale(2);

            $invoice = Invoice::query()->create([
                'student_enrolment_id' => $lockedEnrolment->id,
                'invoice_number' => 'INV-SVC-'.now()->format('Y').'-'.Str::upper(Str::random(10)),
                'invoice_type' => 'service',
                'currency' => config('finance.currency', 'NGN'),
                'gateway_charge_percentage' => $settings->gateway_charge_percentage,
                'gateway_vat_percentage' => $settings->gateway_vat_percentage,
                'academy_profit_percentage' => $settings->academy_profit_percentage,
                'academy_vat_percentage' => $settings->academy_vat_percentage,
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'total' => '0.00',
                'paid_amount' => '0.00',
                'balance' => '0.00',
                'status' => 'pending',
                'due_on' => $validated['dueOn'],
            ]);
            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'description' => $validated['description'],
                'fee_type' => 'service',
                'quantity' => '1.00',
                'unit_amount' => $amount->__toString(),
                'line_total' => $amount->__toString(),
            ]);

            $this->calculator->execute($invoice);
            $this->activity->execute($actor, 'service_invoice.created', $invoice, [
                'invoice_number' => $invoice->invoice_number,
                'student_enrolment_id' => $lockedEnrolment->id,
                'description' => $validated['description'],
                'subtotal' => $amount->__toString(),
                'currency' => $invoice->currency,
            ]);

            return $invoice->refresh();
        });
    }
}
