<?php

namespace App\Livewire\Shared;

use App\Domain\Reporting\ReportDashboardData;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use Livewire\Component;

class ReportsDashboard extends Component
{
    public ?string $from = null;

    public ?string $to = null;

    public ?int $programmeId = null;

    public ?int $sessionId = null;

    public function applyFilters(): void
    {
        $this->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'programmeId' => ['nullable', 'integer', 'exists:admission_programmes,id'],
            'sessionId' => ['nullable', 'integer', 'exists:academic_sessions,id'],
        ]);
    }

    public function render(ReportDashboardData $dashboardData)
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        $canExport = $user->hasRole('Student')
            || $user->hasRole('Instructor')
            || $user->hasPermissionTo('students.view');
        $filters = [
            'from' => $this->from,
            'to' => $this->to,
            'programme_id' => $this->programmeId,
            'session_id' => $this->sessionId,
        ];

        return view('livewire.shared.reports-dashboard', [
            'report' => $dashboardData->execute($user, $filters),
            'enrolments' => $canExport ? $dashboardData->enrolments($user, $filters) : null,
            'programmes' => AdmissionProgramme::query()->where('status', 'active')->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'canExport' => $canExport,
        ]);
    }
}
