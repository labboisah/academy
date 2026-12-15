<?php

namespace App\Livewire\Admin;

use App\Domain\Finance\Actions\CreateServiceInvoice;
use App\Domain\Finance\Actions\VoidInvoice;
use App\Models\Invoice;
use App\Models\StudentEnrolment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class InvoiceManagement extends Component
{
    use WithPagination;

    public ?int $studentEnrolmentId = null;

    public string $description = '';

    public string $amount = '';

    public ?string $dueOn = null;

    public string $studentSearch = '';

    public ?int $voidInvoiceId = null;

    public string $voidReason = '';

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    public function createServiceInvoice(CreateServiceInvoice $createInvoice): void
    {
        $this->authorizeAccess();

        $validated = $this->validate([
            'studentEnrolmentId' => [
                'required',
                'integer',
                Rule::exists('student_enrolments', 'id')->where('status', 'active'),
            ],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'dueOn' => ['nullable', 'date'],
        ]);

        $invoice = $createInvoice->execute(
            auth()->user(),
            StudentEnrolment::query()->findOrFail($validated['studentEnrolmentId']),
            $validated['description'],
            $validated['amount'],
            $validated['dueOn'],
        );

        $this->reset(['studentEnrolmentId', 'description', 'amount', 'dueOn']);
        session()->flash('status', 'Service invoice '.$invoice->invoice_number.' created.');
    }

    public function voidInvoice(VoidInvoice $voidInvoice): void
    {
        $this->authorizeAccess();

        $validated = $this->validate([
            'voidInvoiceId' => ['required', 'integer', 'exists:invoices,id'],
            'voidReason' => ['required', 'string', 'max:1000'],
        ]);

        $invoice = $voidInvoice->execute(
            auth()->user(),
            Invoice::query()->findOrFail($validated['voidInvoiceId']),
            $validated['voidReason'],
        );

        $this->reset(['voidInvoiceId', 'voidReason']);
        session()->flash('status', 'Invoice '.$invoice->invoice_number.' voided.');
    }

    public function render(): View
    {
        $this->authorizeAccess();

        return view('livewire.admin.invoice-management', [
            'invoices' => Invoice::query()
                ->with([
                    'items',
                    'studentEnrolment.student.user',
                    'studentEnrolment.programme',
                    'application.applicant',
                    'application.user',
                    'applicant',
                    'user',
                    'voider',
                ])
                ->latest('id')
                ->paginate(25, pageName: 'invoices-page'),
            'activeEnrolments' => StudentEnrolment::query()
                ->with(['student.user', 'programme', 'session'])
                ->where('status', 'active')
                ->when($this->studentSearch !== '', function (Builder $query): void {
                    $search = '%'.$this->studentSearch.'%';
                    $query->whereHas('student', fn (Builder $student) => $student
                        ->where('student_number', 'like', $search)
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $search)));
                })
                ->latest('id')
                ->limit(100)
                ->get(),
            'voidableInvoices' => Invoice::query()
                ->with(['studentEnrolment.student.user'])
                ->where('invoice_type', '!=', 'application')
                ->where('status', '!=', 'void')
                ->where('paid_amount', '0.00')
                ->where('balance', '>', 0)
                ->whereDoesntHave('allocations')
                ->whereDoesntHave('payments', fn (Builder $query) => $query
                    ->whereIn('status', ['pending', 'superseded', 'successful']))
                ->latest('id')
                ->get(),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('finance.invoices.manage'), 403);
    }
}
