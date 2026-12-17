<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Contracts\PaymentProvider;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StartInvoicePayment
{
    public function __construct(
        private readonly PaymentProvider $provider,
        private readonly InvoiceCalculator $calculator,
        private readonly EnsureTuitionInstallmentCapacity $installmentCapacity,
    ) {}

    public function execute(User $actor, Invoice $invoice, ?string $amount = null): string
    {
        $validated = validator(['amount' => $amount], [
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
        ])->validate();

        $invoice->loadMissing('studentEnrolment.student.user');

        if ($invoice->studentEnrolment?->student?->user_id !== $actor->id) {
            throw new AuthorizationException;
        }

        if (! in_array($invoice->invoice_type, ['tuition', 'service'], true)) {
            throw ValidationException::withMessages([
                'invoice' => 'Application invoices must be paid through the application checkout.',
            ]);
        }

        $providerName = (string) config('finance.default_provider', 'paystack');
        if (! in_array($providerName, ['paystack', 'flutterwave'], true)) {
            throw new RuntimeException('The configured payment provider is not supported.');
        }

        $payment = DB::transaction(function () use ($invoice, $providerName, $validated) {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->calculator->execute($lockedInvoice);
            $lockedInvoice->refresh();
            $balance = BigDecimal::of((string) $lockedInvoice->balance);

            if ($lockedInvoice->status === 'void') {
                throw ValidationException::withMessages([
                    'invoice' => 'A void invoice cannot be paid.',
                ]);
            }

            if ($balance->isZero()) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice has no remaining balance.',
                ]);
            }

            $paymentAmount = isset($validated['amount'])
                ? BigDecimal::of($validated['amount'])->toScale(2)
                : $balance;

            if ($paymentAmount->compareTo($balance) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment cannot exceed the invoice balance.',
                ]);
            }

            if ($lockedInvoice->invoice_type !== 'tuition' && ! $paymentAmount->isEqualTo($balance)) {
                throw ValidationException::withMessages([
                    'amount' => 'Only registration invoices can be paid in installments.',
                ]);
            }

            $payment = Payment::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('provider', $providerName)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($payment && BigDecimal::of((string) $payment->amount)->isEqualTo($paymentAmount)) {
                return $payment;
            }

            $this->installmentCapacity->assertAvailable($lockedInvoice);

            if ($payment) {
                $payment->update(['status' => 'superseded']);
            }

            return Payment::query()->create([
                'provider' => $providerName,
                'provider_reference' => 'KBA-PAY-'.Str::ulid(),
                'idempotency_key' => 'invoice:'.$lockedInvoice->id.':'.Str::ulid(),
                'currency' => $lockedInvoice->currency,
                'amount' => $paymentAmount->__toString(),
                'status' => 'pending',
                'student_enrolment_id' => $lockedInvoice->student_enrolment_id,
                'invoice_id' => $lockedInvoice->id,
                'provider_metadata' => [],
            ]);
        });

        $checkoutUrl = $payment->provider_metadata['checkout_url'] ?? null;
        if (is_string($checkoutUrl) && $checkoutUrl !== '') {
            return $checkoutUrl;
        }

        $checkout = $this->provider->initializeCheckout(
            $payment->provider_reference,
            (string) $payment->amount,
            $payment->currency,
            $payment->studentEnrolment->student->user->email,
            route('student.payments.return', $payment),
        );

        if ($checkout['reference'] !== $payment->provider_reference) {
            throw new RuntimeException('The payment provider returned a different payment reference.');
        }

        $payment->update([
            'provider_metadata' => array_merge($payment->provider_metadata ?? [], [
                'checkout_url' => $checkout['checkout_url'],
            ]),
        ]);

        return $checkout['checkout_url'];
    }
}
