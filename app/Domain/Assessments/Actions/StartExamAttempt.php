<?php

namespace App\Domain\Assessments\Actions;

use App\Models\ExamAttempt;
use App\Models\ExamDefinition;
use App\Models\StudentCourseEnrolment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartExamAttempt
{
    public function execute(ExamDefinition $exam, StudentCourseEnrolment $courseEnrolment): ExamAttempt
    {
        if ($exam->status !== 'published') {
            throw ValidationException::withMessages(['exam' => 'The exam is not published.']);
        }
        if (now()->lt($exam->starts_at) || now()->gt($exam->ends_at)) {
            throw ValidationException::withMessages(['exam' => 'The exam is outside its permitted window.']);
        }
        if ($courseEnrolment->course_offering_id !== $exam->course_offering_id
            || $courseEnrolment->status !== 'active') {
            throw ValidationException::withMessages([
                'student_course_enrolment_id' => 'The student is not enrolled for this exam.',
            ]);
        }

        return DB::transaction(function () use ($exam, $courseEnrolment) {
            $active = ExamAttempt::query()
                ->where('exam_definition_id', $exam->id)
                ->where('student_course_enrolment_id', $courseEnrolment->id)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->first();
            if ($active) {
                return $active;
            }

            $attemptCount = ExamAttempt::query()
                ->where('exam_definition_id', $exam->id)
                ->where('student_course_enrolment_id', $courseEnrolment->id)
                ->lockForUpdate()
                ->count();
            if ($attemptCount >= $exam->attempt_limit) {
                throw ValidationException::withMessages([
                    'attempt' => 'The allowed attempt limit has been reached.',
                ]);
            }

            return ExamAttempt::query()->create([
                'exam_definition_id' => $exam->id,
                'student_course_enrolment_id' => $courseEnrolment->id,
                'started_at' => now(),
                'expires_at' => now()->addMinutes($exam->duration_minutes),
                'status' => 'in_progress',
            ]);
        });
    }
}
