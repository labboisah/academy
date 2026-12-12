<?php

namespace App\Domain\Finance\Actions;

use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\StudentEnrolment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateInvoice
{
    public function __construct(private readonly InvoiceCalculator $calculator) {}

    public function execute(StudentEnrolment $enrolment, FeeStructure $feeStructure, ?string $dueOn = null): Invoice
    {
        return DB::transaction(function () use ($enrolment, $feeStructure, $dueOn) {
            if ($feeStructure->admission_programme_id !== $enrolment->admission_programme_id
                || $feeStructure->academic_session_id !== $enrolment->academic_session_id) {
                throw new \InvalidArgumentException('Fee structure does not match the student enrolment.');
            }

            $invoice = Invoice::query()->create([
                'student_enrolment_id' => $enrolment->id,
                'invoice_number' => 'INV-'.now()->format('Y').'-'.Str::upper(Str::random(10)),
                'currency' => $feeStructure->status === 'active'
                    ? config('finance.currency', 'NGN')
                    : 'NGN',
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'total' => '0.00',
                'paid_amount' => '0.00',
                'balance' => '0.00',
                'status' => 'pending',
                'due_on' => $dueOn,
            ]);

            foreach ($feeStructure->items()->get() as $item) {
                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'description' => $item->name,
                    'fee_type' => $item->fee_type,
                    'quantity' => '1',
                    'unit_amount' => (string) $item->amount,
                    'line_total' => (string) $item->amount,
                ]);
            }

            $this->calculator->execute($invoice);

            return $invoice->refresh();
        });
    }
}
