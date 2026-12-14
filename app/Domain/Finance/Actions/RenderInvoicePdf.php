<?php

namespace App\Domain\Finance\Actions;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

class RenderInvoicePdf
{
    public function execute(Invoice $invoice): string
    {
        $invoice->loadMissing([
            'items',
            'application.family',
            'application.programme',
            'application.session',
            'applicant',
            'studentEnrolment.student.user',
            'studentEnrolment.programme',
            'studentEnrolment.session',
        ]);

        return Pdf::loadView('finance.invoice', [
            'invoice' => $invoice,
            'logoPath' => public_path('images/kernelbridge-academy-logo.jpg'),
        ])->setPaper('a4')->output();
    }
}
