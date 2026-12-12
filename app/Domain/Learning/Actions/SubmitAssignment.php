<?php

namespace App\Domain\Learning\Actions;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\StudentCourseEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitAssignment
{
    public function execute(
        User $actor,
        Assignment $assignment,
        StudentCourseEnrolment $courseEnrolment,
        ?string $answerText,
        ?string $filePath = null,
        ?string $originalName = null,
    ): AssignmentSubmission {
        if ($courseEnrolment->studentEnrolment()->whereHas(
            'student',
            fn ($query) => $query->where('user_id', $actor->id),
        )->doesntExist()) {
            throw new AuthorizationException;
        }

        if ($assignment->course_offering_id !== $courseEnrolment->course_offering_id) {
            throw ValidationException::withMessages([
                'assignment' => 'The student is not enrolled in the assignment course offering.',
            ]);
        }

        if ($courseEnrolment->status !== 'active') {
            throw ValidationException::withMessages([
                'student' => 'The course enrolment is not active.',
            ]);
        }

        if ($assignment->status !== 'published') {
            throw ValidationException::withMessages([
                'assignment' => 'This assignment is not open for submissions.',
            ]);
        }

        if ($assignment->due_at && now()->greaterThan($assignment->due_at) && ! $assignment->allow_late) {
            throw ValidationException::withMessages([
                'assignment' => 'The assignment deadline has passed.',
            ]);
        }

        if (blank($answerText) && blank($filePath)) {
            throw ValidationException::withMessages([
                'submission' => 'Provide answer text or a submission file.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $courseEnrolment, $answerText, $filePath, $originalName) {
            return AssignmentSubmission::query()->updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'student_course_enrolment_id' => $courseEnrolment->id,
                ],
                [
                    'answer_text' => $answerText,
                    'disk' => 'private',
                    'file_path' => $filePath,
                    'original_name' => $originalName,
                    'submitted_at' => now(),
                    'status' => 'submitted',
                ],
            );
        });
    }
}
