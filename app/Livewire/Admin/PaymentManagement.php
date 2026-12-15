<?php

namespace App\Livewire\Admin;

use App\Domain\Finance\Actions\RecordManualPayment as RecordManualPaymentAction;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class PaymentManagement extends Component
{
    use WithPagination;

    public ?int $invoiceId = null;

    public string $amount = '';

    public string $method = '';

    public string $reference = '';

    public string $receivedAt = '';

    public string $notes = '';

    public string $invoiceSearch = '';

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->receivedAt = now()->toDateString();
    }

    public function recordManualPayment(RecordManualPaymentAction $recordPayment): void
    {
        $this->authorizeAccess();

        $validated = $this->validate([
            'invoiceId' => ['required', 'integer', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'pos', 'cheque', 'other'])],
            'reference' => [
                'required',
                'string',
                'max:80',
                Rule::unique('payments', 'provider_reference')
                    ->where(fn (QueryBuilder $query) => $query->where('provider', 'manual')),
            ],
            'receivedAt' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payment = $recordPayment->execute(
            auth()->user(),
            Invoice::query()->findOrFail($validated['invoiceId']),
            $validated['amount'],
            $validated['method'],
            $validated['reference'],
            $validated['receivedAt'],
            $validated['notes'] !== '' ? $validated['notes'] : null,
        );

        $this->reset(['invoiceId', 'amount', 'method', 'reference', 'notes']);
        $this->receivedAt = now()->toDateString();
        session()->flash('status', 'Manual payment '.$payment->provider_reference.' recorded and applied.');
    }

    public function render(): View
    {
        $this->authorizeAccess();

        return view('livewire.admin.payment-management', [
            'payments' => Payment::query()
                ->with([
                    'invoice',
                    'studentEnrolment.student.user',
                    'application.applicant',
                    'application.user',
                ])
                ->latest('id')
                ->paginate(25, pageName: 'payments-page'),
            'outstandingInvoices' => Invoice::query()
                ->with(['studentEnrolment.student.user', 'application.applicant', 'applicant', 'user'])
                ->where('status', '!=', 'void')
                ->where('balance', '>', 0)
                ->when($this->invoiceSearch !== '', function (EloquentBuilder $query): void {
                    $search = '%'.$this->invoiceSearch.'%';
                    $query->where(function (EloquentBuilder $matches) use ($search): void {
                        $matches
                            ->where('invoice_number', 'like', $search)
                            ->orWhereHas('studentEnrolment.student', fn (EloquentBuilder $student) => $student
                                ->where('student_number', 'like', $search)
                                ->orWhereHas('user', fn (EloquentBuilder $user) => $user->where('name', 'like', $search)))
                            ->orWhereHas('applicant', fn (EloquentBuilder $applicant) => $applicant
                                ->where('first_name', 'like', $search)
                                ->orWhere('last_name', 'like', $search))
                            ->orWhereHas('application.applicant', fn (EloquentBuilder $applicant) => $applicant
                                ->where('first_name', 'like', $search)
                                ->orWhere('last_name', 'like', $search));
                    });
                })
                ->latest('id')
                ->limit(100)
                ->get(),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('finance.payments.record'), 403);
    }
}
