<?php

namespace App\Livewire\Student;

use App\Domain\Finance\Actions\EnsureTuitionInstallmentCapacity;
use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class InvoicePortal extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);

        return view('livewire.student.invoice-portal', [
            'paymentProvider' => config('finance.default_provider', 'paystack'),
            'maxInstallments' => EnsureTuitionInstallmentCapacity::MAX_INSTALLMENTS,
            'invoices' => Invoice::query()
                ->with(['payments' => fn ($query) => $query
                    ->whereIn('status', ['pending', 'successful'])
                    ->latest('id')])
                ->withCount([
                    'payments as successful_installment_count' => fn ($query) => $query
                        ->where('status', 'successful'),
                    'payments as reserved_installment_count' => fn ($query) => $query
                        ->whereIn('status', ['pending', 'superseded', 'successful']),
                ])
                ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }
}
