<?php

namespace App\Domain\Certificates\Actions;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\CertificateFinancialWaiver;
use App\Models\CertificateTemplate;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\ExamAttempt;
use App\Models\ExamDefinition;
use App\Models\ExamQuestion;
use App\Models\Invoice;
use App\Models\ProgrammeCourse;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;

class AssessCertificateEligibility
{
    /**
     * @return array{eligible: bool, issues: array<int, string>}
     */
    public function execute(StudentEnrolment $enrolment, CertificateTemplate $template): array
    {
        $issues = [];
        $programmeCourses = ProgrammeCourse::query()
            ->where('admission_programme_id', $enrolment->admission_programme_id)
            ->where('is_mandatory', true)
            ->get();
        $mandatoryCourseIds = $programmeCourses->pluck('course_id');

        if ($mandatoryCourseIds->isEmpty()) {
            $issues[] = 'No mandatory courses are configured for this programme.';
        }

        $courseEnrolments = StudentCourseEnrolment::query()
            ->with('offering')
            ->where('student_enrolment_id', $enrolment->id)
            ->whereHas('offering.batch', fn ($query) => $query
                ->where('admission_programme_id', $enrolment->admission_programme_id)
                ->where('academic_session_id', $enrolment->academic_session_id))
            ->whereHas('offering', fn ($query) => $query->whereIn('course_id', $mandatoryCourseIds))
            ->get();
        $courseEnrolmentIds = $courseEnrolments->pluck('id');
        $resultsByCourse = CourseResult::query()
            ->with('studentCourseEnrolment.offering')
            ->where('status', 'published')
            ->whereIn('student_course_enrolment_id', $courseEnrolmentIds)
            ->get()
            ->keyBy(fn (CourseResult $result): int => (int) $result->studentCourseEnrolment->offering->course_id);

        foreach ($mandatoryCourseIds as $courseId) {
            $result = $resultsByCourse->get((int) $courseId);
            if (! $result || (float) $result->maximum_score <= 0
                || ((float) $result->raw_score / (float) $result->maximum_score * 100) < (float) $template->passing_score) {
                $issues[] = 'A mandatory course is incomplete or its published result is below the passing score.';
                break;
            }
        }

        $offeringIds = CourseOffering::query()
            ->whereIn('course_id', $mandatoryCourseIds)
            ->whereHas('batch', fn ($query) => $query
                ->where('admission_programme_id', $enrolment->admission_programme_id)
                ->where('academic_session_id', $enrolment->academic_session_id))
            ->pluck('id');
        $exams = ExamDefinition::query()
            ->whereIn('course_offering_id', $offeringIds)
            ->where('status', 'published')
            ->get();

        if ($mandatoryCourseIds->isNotEmpty() && $exams->isEmpty()) {
            $issues[] = 'No published examinations are configured for mandatory courses.';
        }

        $examIds = $exams->pluck('id');
        $examAttempts = ExamAttempt::query()
            ->whereIn('student_course_enrolment_id', $courseEnrolmentIds)
            ->whereIn('exam_definition_id', $examIds)
            ->where('status', 'submitted')
            ->get()
            ->groupBy('exam_definition_id');
        $examTotals = ExamQuestion::query()
            ->whereIn('exam_definition_id', $examIds)
            ->selectRaw('exam_definition_id, SUM(marks) as total_marks')
            ->groupBy('exam_definition_id')
            ->pluck('total_marks', 'exam_definition_id');

        foreach ($exams as $exam) {
            $totalMarks = (float) $examTotals->get($exam->id, 0);
            $hasPassingAttempt = $examAttempts->get($exam->id, collect())->contains(
                fn (ExamAttempt $attempt): bool => $this->attemptPassed(
                    $attempt,
                    $totalMarks,
                    (float) $template->passing_score,
                ),
            );

            if (! $hasPassingAttempt) {
                $issues[] = 'Every published examination for mandatory courses must have a passing submitted attempt.';
                break;
            }
        }

        if ($template->requires_graded_assignments) {
            $assignments = Assignment::query()
                ->whereIn('course_offering_id', $offeringIds)
                ->whereIn('status', ['active', 'published'])
                ->get();
            $submissions = AssignmentSubmission::query()
                ->with('feedback')
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->whereIn('student_course_enrolment_id', $courseEnrolmentIds)
                ->get()
                ->keyBy(fn (AssignmentSubmission $submission): string => $submission->assignment_id.':'.$submission->student_course_enrolment_id);
            $courseEnrolmentsByOffering = $courseEnrolments->keyBy('course_offering_id');

            foreach ($assignments as $assignment) {
                $courseEnrolment = $courseEnrolmentsByOffering->get($assignment->course_offering_id);
                $submission = $courseEnrolment
                    ? $submissions->get($assignment->id.':'.$courseEnrolment->id)
                    : null;
                $feedback = $submission?->feedback->sortByDesc('id')->first();

                if (! $feedback || $feedback->grade === null
                    || (float) $feedback->maximum_grade <= 0
                    || ((float) $feedback->grade / (float) $feedback->maximum_grade * 100) < (float) $template->passing_score) {
                    $issues[] = 'Every active assignment in mandatory courses must be submitted and pass its latest grade.';
                    break;
                }
            }
        }

        if ($template->attendance_minimum !== null) {
            $attendance = AttendanceRecord::query()
                ->whereIn('student_course_enrolment_id', $courseEnrolmentIds)
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as attended', ['Present', 'Late'])
                ->first();
            $attendancePercentage = (int) $attendance->total > 0
                ? (int) $attendance->attended / (int) $attendance->total * 100
                : 0;

            if ($attendancePercentage < (float) $template->attendance_minimum) {
                $issues[] = 'The configured minimum attendance has not been met.';
            }
        }

        if ($template->requires_financial_clearance) {
            $hasOutstandingBalance = Invoice::query()
                ->where('student_enrolment_id', $enrolment->id)
                ->whereNotIn('status', ['void', 'cancelled'])
                ->where('balance', '>', 0)
                ->exists();
            $hasFinancialWaiver = CertificateFinancialWaiver::query()
                ->where('student_enrolment_id', $enrolment->id)
                ->exists();

            if ($hasOutstandingBalance && ! $hasFinancialWaiver) {
                $issues[] = 'Outstanding financial obligations must be cleared or formally waived.';
            }
        }

        return [
            'eligible' => $issues === [],
            'issues' => $issues,
        ];
    }

    private function attemptPassed(ExamAttempt $attempt, float $totalMarks, float $passingScore): bool
    {
        $externalStatus = data_get($attempt->alignex_result, 'result_status');
        if ($externalStatus === 'passed') {
            return true;
        }
        if ($externalStatus === 'failed' || $totalMarks <= 0 || $attempt->score === null) {
            return false;
        }

        return (float) $attempt->score / $totalMarks * 100 >= $passingScore;
    }
}
