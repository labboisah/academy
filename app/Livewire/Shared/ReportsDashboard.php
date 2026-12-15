<?php

namespace App\Livewire\Shared;

use App\Domain\Reporting\ReportDashboardData;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ReportsDashboard extends Component
{
    private const ACADEMIC_OVERVIEW_CATEGORIES = [
        'programmes',
        'courses',
        'students',
        'certificates',
        'classrooms',
        'facilitators',
        'applications',
        'admissions',
    ];

    public bool $overviewOnly = false;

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

    public function render(ReportDashboardData $dashboardData): View
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        $canExport = ! $this->overviewOnly && ($user->hasRole('Student')
            || $user->hasRole('Instructor')
            || $user->hasPermissionTo('students.view'));
        $filters = [
            'from' => $this->from,
            'to' => $this->to,
            'programme_id' => $this->programmeId,
            'session_id' => $this->sessionId,
        ];
        $report = $dashboardData->execute(
            $user,
            $filters,
            $this->overviewOnly ? self::ACADEMIC_OVERVIEW_CATEGORIES : null,
        );

        return view('livewire.shared.reports-dashboard', [
            'report' => $report,
            'enrolments' => $canExport ? $dashboardData->enrolments($user, $filters) : null,
            'programmes' => $this->overviewOnly
                ? []
                : AdmissionProgramme::query()->where('status', 'active')->orderBy('name')->get(),
            'sessions' => $this->overviewOnly
                ? []
                : AcademicSession::query()->orderByDesc('starts_on')->get(),
            'canExport' => $canExport,
            'overviewOnly' => $this->overviewOnly,
        ]);
    }
}
