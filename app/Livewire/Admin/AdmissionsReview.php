<?php

namespace App\Livewire\Admin;

use App\Domain\Admissions\Actions\ConvertApplicationToStudent;
use App\Domain\Admissions\Actions\TransitionApplication;
use App\Models\Application;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AdmissionsReview extends Component
{
    public ?int $applicationId = null;

    public string $actionStatus = '';

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAnyPermission(['admissions.view', 'admissions.approve', 'admissions.reject']), 403);
    }

    public function viewApplication(int $applicationId): void
    {
        abort_unless(auth()->user()?->hasAnyPermission(['admissions.view', 'admissions.approve', 'admissions.reject']), 403);

        $application = Application::query()
            ->whereIn('status', ['Submitted', 'Under Review', 'Approved', 'Rejected'])
            ->findOrFail($applicationId);

        $this->applicationId = $application->id;
        $this->reset(['actionStatus', 'reason']);
        $this->resetValidation();
    }

    public function updateApplicationStatus(TransitionApplication $service): void
    {
        abort_unless(auth()->user()?->hasAnyPermission(['admissions.approve', 'admissions.reject']), 403);

        $application = Application::query()
            ->whereIn('status', ['Submitted', 'Under Review', 'Approved', 'Rejected'])
            ->findOrFail($this->applicationId);
        $this->resetValidation();
        $this->validate([
            'actionStatus' => ['required', Rule::in(['Under Review', 'Approved', 'Rejected'])],
            'reason' => [Rule::requiredIf(in_array($this->actionStatus, ['Approved', 'Rejected'], true)), 'nullable', 'string', 'max:1000'],
        ]);

        $service->execute(auth()->user(), $application, $this->actionStatus, $this->reason ?: null);
        session()->flash('status', 'Application status updated.');
        $this->reset(['actionStatus', 'reason']);
        $this->resetValidation();
    }

    public function convertApplicationToStudent(ConvertApplicationToStudent $service): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.approve'), 403);
        $application = Application::query()
            ->whereIn('status', ['Submitted', 'Under Review', 'Approved', 'Rejected'])
            ->findOrFail($this->applicationId);
        $student = $service->execute(auth()->user(), $application);
        session()->flash('status', 'Student '.$student->student_number.' registered.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasAnyPermission(['admissions.view', 'admissions.approve', 'admissions.reject']), 403);

        return view('livewire.admin.admissions-review', [
            'applications' => Application::query()
                ->with(['applicant', 'programme', 'session', 'student', 'family'])
                ->whereIn('status', ['Submitted', 'Under Review', 'Approved', 'Rejected'])
                ->orderByDesc('submitted_at')
                ->paginate(20),
            'selectedApplication' => $this->applicationId
                ? Application::query()
                    ->with(['applicant', 'programme', 'session', 'family', 'student', 'documents', 'modules.course', 'skills'])
                    ->whereIn('status', ['Submitted', 'Under Review', 'Approved', 'Rejected'])
                    ->find($this->applicationId)
                : null,
        ]);
    }
}
