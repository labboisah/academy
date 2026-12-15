<?php

namespace App\Domain\Reporting;

use App\Models\AdmissionProgramme;
use App\Models\Application;
use App\Models\AssignmentFeedback;
use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseResult;
use App\Models\Invoice;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

class ReportDashboardData
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function enrolments(User $user, array $filters = []): LengthAwarePaginator
    {
        $filters = Validator::make($filters, [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'programme_id' => ['nullable', 'integer', 'exists:admission_programmes,id'],
            'session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
        ])->validate();
        abort_unless(
            $user->hasRole('Student')
                || $user->hasRole('Instructor')
                || $user->hasPermissionTo('students.view'),
            403,
        );

        $query = $this->enrolmentQuery($filters)
            ->with(['student.user', 'programme', 'session'])
            ->when($user->hasRole('Student'), fn (Builder $builder) => $builder
                ->whereHas('student', fn (Builder $students) => $students->where('user_id', $user->id)))
            ->when($user->hasRole('Instructor') && ! $user->hasAnyRole(['Super Admin', 'Academy Admin']), fn (Builder $builder) => $builder
                ->whereHas('courseEnrolments.offering', fn (Builder $offerings) => $offerings->where('instructor_id', $user->id)))
            ->orderByDesc('student_enrolments.id');

        return $query->paginate(20);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<string>|null  $sections
     * @return array<string, mixed>
     */
    public function execute(User $user, array $filters = [], ?array $sections = null): array
    {
        $filters = Validator::make($filters, [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'programme_id' => ['nullable', 'integer', 'exists:admission_programmes,id'],
            'session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
        ])->validate();

        if ($user->hasRole('Student')) {
            return $this->studentDashboard($user, $filters);
        }

        $isInstructor = $user->hasRole('Instructor')
            && ! $user->hasAnyRole(['Super Admin', 'Academy Admin']);
        $includes = fn (string $section): bool => $sections === null || in_array($section, $sections, true);
        $data = [];
        if ($user->hasPermissionTo('academics.structure.manage') && ($includes('programmes') || $includes('courses'))) {
            if ($includes('programmes')) {
                $programmeCounts = AdmissionProgramme::query()
                    ->when(isset($filters['programme_id']), fn (Builder $query) => $query->whereKey($filters['programme_id']))
                    ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active', ['active'])
                    ->first();
                $data['programmes'] = [
                    'active' => (int) $programmeCounts->active,
                    'total' => (int) $programmeCounts->total,
                ];
            }
            if ($includes('courses')) {
                $courseCounts = Course::query()
                    ->when(isset($filters['programme_id']), fn (Builder $query) => $query->whereHas(
                        'programmeMappings',
                        fn (Builder $mappings) => $mappings->where('admission_programme_id', $filters['programme_id']),
                    ))
                    ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active', ['active'])
                    ->first();
                $data['courses'] = [
                    'active' => (int) $courseCounts->active,
                    'total' => (int) $courseCounts->total,
                ];
            }
        }
        if ($user->hasPermissionTo('academics.configuration.manage') && $includes('classrooms')) {
            $classroomCounts = Classroom::query()
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($total): int => (int) $total);
            $data['classrooms'] = [
                'active' => (int) ($classroomCounts['active'] ?? 0),
                'total' => (int) $classroomCounts->sum(),
            ];
        }
        if ($user->hasPermissionTo('users.manage') && $includes('facilitators')) {
            $facilitatorCounts = User::query()
                ->role('Instructor')
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($total): int => (int) $total);
            $data['facilitators'] = [
                'active' => (int) ($facilitatorCounts['active'] ?? 0),
                'total' => (int) $facilitatorCounts->sum(),
            ];
        }
        if ($user->hasPermissionTo('admissions.view') && ($includes('applications') || $includes('admissions'))) {
            $applicationCounts = $this->applicationCounts($filters);
            if ($includes('applications')) {
                $data['applications'] = $applicationCounts;
            }
            if ($includes('admissions')) {
                $data['admissions'] = [
                    'approved' => (int) ($applicationCounts['Approved'] ?? 0),
                    'converted_to_students' => Student::query()
                        ->whereHas('application', fn (Builder $query) => $this->applyApplicationFilters(
                            $query->where('status', 'Approved'),
                            $filters,
                        ))
                        ->count(),
                ];
            }
        }
        if ($user->hasPermissionTo('students.view') && ($includes('students') || $includes('enrolments'))) {
            $hasEnrolmentFilters = isset($filters['programme_id'])
                || isset($filters['session_id'])
                || isset($filters['from'])
                || isset($filters['to']);
            if ($includes('students')) {
                $studentCounts = Student::query()
                    ->when($hasEnrolmentFilters || $isInstructor, function (Builder $query) use ($filters, $isInstructor, $user): void {
                        $query->whereHas('enrolments', function (Builder $enrolments) use ($filters, $isInstructor, $user): void {
                            $this->applyEnrolmentFilters($enrolments, $filters);
                            if ($isInstructor) {
                                $enrolments->whereHas(
                                    'courseEnrolments.offering',
                                    fn (Builder $offerings) => $offerings->where('instructor_id', $user->id),
                                );
                            }
                        });
                    })
                    ->select('status')
                    ->selectRaw('COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->map(fn ($total): int => (int) $total);
                $data['students'] = [
                    'active' => (int) ($studentCounts['active'] ?? 0),
                    'total' => (int) $studentCounts->sum(),
                ];
            }

            if ($includes('enrolments')) {
                if ($isInstructor) {
                    $participations = $this->scopeCourseEnrolments(
                        StudentCourseEnrolment::query(),
                        $user,
                        true,
                        $filters,
                    );
                    $data['enrolments'] = [
                        'active' => (clone $participations)->where('status', 'active')->count(),
                        'total' => $participations->count(),
                        'course_participations' => (clone $participations)->where('status', 'active')->count(),
                    ];
                } else {
                    $data['enrolments'] = [
                        'active' => $this->enrolmentQuery($filters)->where('status', 'active')->count(),
                        'total' => $this->enrolmentQuery($filters)->count(),
                        'course_participations' => StudentCourseEnrolment::query()
                            ->whereHas('studentEnrolment', fn (Builder $query) => $this->applyEnrolmentFilters($query, $filters))
                            ->count(),
                    ];
                }
            }
        }
        if ($user->hasPermissionTo('attendance.view') && $includes('attendance')) {
            $attendance = AttendanceRecord::query()
                ->whereHas('courseEnrolment', fn (Builder $query) => $this->scopeCourseEnrolments($query, $user, $isInstructor, $filters))
                ->when(isset($filters['from']), fn (Builder $query) => $query->whereHas('session', fn (Builder $sessions) => $sessions->whereDate('session_date', '>=', $filters['from'])))
                ->when(isset($filters['to']), fn (Builder $query) => $query->whereHas('session', fn (Builder $sessions) => $sessions->whereDate('session_date', '<=', $filters['to'])))
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
            $data['attendance'] = $attendance->all();
        }
        if ($user->hasPermissionTo('finance.reports.view') && ($includes('finance') || $includes('payments'))) {
            if ($includes('finance')) {
                $invoiceTotals = Invoice::query()
                    ->whereHas('studentEnrolment', fn (Builder $query) => $this->applyEnrolmentFilters($query, $filters))
                    ->selectRaw('COALESCE(SUM(total), 0) as invoiced, COALESCE(SUM(paid_amount), 0) as paid, COALESCE(SUM(balance), 0) as outstanding')
                    ->first();
                $data['finance'] = [
                    'invoiced' => (string) $invoiceTotals->invoiced,
                    'paid' => (string) $invoiceTotals->paid,
                    'outstanding' => (string) $invoiceTotals->outstanding,
                    'successful_payments' => Payment::query()
                        ->where('status', 'successful')
                        ->whereHas('studentEnrolment', fn (Builder $query) => $this->applyEnrolmentFilters($query, $filters))
                        ->count(),
                ];
            }
            if ($includes('payments')) {
                $hasReportFilters = isset($filters['programme_id'])
                    || isset($filters['session_id'])
                    || isset($filters['from'])
                    || isset($filters['to']);
                $paymentCounts = Payment::query()
                    ->when($hasReportFilters, fn (Builder $query) => $query->where(function (Builder $payments) use ($filters): void {
                        $payments
                            ->whereHas('studentEnrolment', fn (Builder $enrolments) => $this->applyEnrolmentFilters($enrolments, $filters))
                            ->orWhereHas('application', fn (Builder $applications) => $this->applyApplicationFilters($applications, $filters));
                    }))
                    ->select('status')
                    ->selectRaw('COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->map(fn ($total): int => (int) $total);
                $data['payments'] = [
                    'total' => (int) $paymentCounts->sum(),
                    'by_status' => $paymentCounts->all(),
                ];
            }
        }
        if ($user->hasPermissionTo('academics.results.view') && $includes('assessments')) {
            $results = CourseResult::query()
                ->where('status', 'published')
                ->whereHas('studentCourseEnrolment', fn (Builder $query) => $this->scopeCourseEnrolments($query, $user, $isInstructor, $filters))
                ->selectRaw('COUNT(*) as published, COALESCE(AVG(raw_score * 100.0 / NULLIF(maximum_score, 0)), 0) as average_percentage')
                ->first();
            $data['assessments'] = [
                'published_results' => (int) $results->published,
                'average_percentage' => round((float) $results->average_percentage, 2),
            ];
        }
        if ($user->hasPermissionTo('certificates.view') && $includes('certificates')) {
            $data['certificates'] = Certificate::query()
                ->whereHas('studentEnrolment', fn (Builder $query) => $this->applyEnrolmentFilters($query, $filters))
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();
        }
        if ($user->hasPermissionTo('learning.reports.view') && $includes('learning')) {
            $data['learning'] = [
                'completed_lessons' => LessonProgress::query()
                    ->where('status', 'completed')
                    ->whereHas('studentCourseEnrolment', fn (Builder $query) => $this->scopeCourseEnrolments($query, $user, $isInstructor, $filters))
                    ->count(),
                'graded_assignments' => AssignmentFeedback::query()
                    ->whereHas('submission.courseEnrolment', fn (Builder $query) => $this->scopeCourseEnrolments($query, $user, $isInstructor, $filters))
                    ->count(),
            ];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function studentDashboard(User $user, array $filters): array
    {
        $enrolments = $this->enrolmentQuery($filters)
            ->whereHas('student', fn (Builder $query) => $query->where('user_id', $user->id));
        $enrolmentIds = (clone $enrolments)->select('student_enrolments.id');
        $courseEnrolments = StudentCourseEnrolment::query()
            ->whereHas('studentEnrolment', fn (Builder $query) => $query
                ->whereIn('student_enrolments.id', $enrolmentIds));
        $attendance = AttendanceRecord::query()
            ->whereHas('courseEnrolment', fn (Builder $query) => $query
                ->whereIn('student_course_enrolments.id', (clone $courseEnrolments)->select('student_course_enrolments.id')))
            ->when(isset($filters['from']), fn (Builder $query) => $query->whereHas('session', fn (Builder $sessions) => $sessions->whereDate('session_date', '>=', $filters['from'])))
            ->when(isset($filters['to']), fn (Builder $query) => $query->whereHas('session', fn (Builder $sessions) => $sessions->whereDate('session_date', '<=', $filters['to'])))
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as attended', ['Present', 'Late'])
            ->first();
        $fees = Invoice::query()
            ->whereIn('student_enrolment_id', $enrolmentIds)
            ->selectRaw('COALESCE(SUM(total), 0) as invoiced, COALESCE(SUM(balance), 0) as outstanding')
            ->first();

        return [
            'student' => [
                'courses' => (clone $courseEnrolments)->where('status', 'active')->count(),
                'attendance_percentage' => (int) $attendance->total > 0
                    ? round((int) $attendance->attended / (int) $attendance->total * 100, 2)
                    : 0,
                'published_results' => CourseResult::query()
                    ->where('status', 'published')
                    ->whereIn('student_course_enrolment_id', (clone $courseEnrolments)->select('student_course_enrolments.id'))
                    ->count(),
                'invoiced' => (string) $fees->invoiced,
                'outstanding' => (string) $fees->outstanding,
                'completed_lessons' => LessonProgress::query()
                    ->where('status', 'completed')
                    ->whereIn('student_course_enrolment_id', (clone $courseEnrolments)->select('student_course_enrolments.id'))
                    ->count(),
                'certificates' => Certificate::query()
                    ->where('status', 'issued')
                    ->whereIn('student_enrolment_id', $enrolmentIds)
                    ->count(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    private function applicationCounts(array $filters): array
    {
        return $this->applyApplicationFilters(Application::query(), $filters)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyApplicationFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when(isset($filters['programme_id']), fn (Builder $query) => $query->where('admission_programme_id', $filters['programme_id']))
            ->when(isset($filters['session_id']), fn (Builder $query) => $query->where('academic_session_id', $filters['session_id']))
            ->when(isset($filters['from']), fn (Builder $query) => $query->whereDate('submitted_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn (Builder $query) => $query->whereDate('submitted_at', '<=', $filters['to']));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function enrolmentQuery(array $filters): Builder
    {
        return $this->applyEnrolmentFilters(StudentEnrolment::query(), $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyEnrolmentFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when(isset($filters['programme_id']), fn (Builder $builder) => $builder->where('admission_programme_id', $filters['programme_id']))
            ->when(isset($filters['session_id']), fn (Builder $builder) => $builder->where('academic_session_id', $filters['session_id']))
            ->when(isset($filters['from']), fn (Builder $builder) => $builder->whereDate('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn (Builder $builder) => $builder->whereDate('created_at', '<=', $filters['to']));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scopeCourseEnrolments(Builder $query, User $user, bool $isInstructor, array $filters): Builder
    {
        return $query
            ->when($user->hasRole('Student'), fn (Builder $builder) => $builder
                ->whereHas('studentEnrolment.student', fn (Builder $students) => $students->where('user_id', $user->id)))
            ->when($isInstructor, fn (Builder $builder) => $builder
                ->whereHas('offering', fn (Builder $offerings) => $offerings->where('instructor_id', $user->id)))
            ->whereHas('studentEnrolment', fn (Builder $enrolments) => $this->applyEnrolmentFilters($enrolments, $filters));
    }
}
