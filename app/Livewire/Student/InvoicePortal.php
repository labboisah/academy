<?php

namespace App\Livewire\Student;

use App\Models\Invoice;
use Livewire\Component;
use Livewire\WithPagination;

class InvoicePortal extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);

        return view('livewire.student.invoice-portal', [
            'invoices' => Invoice::query()
                ->with(['payments' => fn ($query) => $query->where('status', 'successful')->latest('id')])
                ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }
}
