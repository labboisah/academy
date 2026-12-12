<?php

namespace App\Domain\Learning\Actions;

use App\Models\AssignmentFeedback;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GradeAssignmentSubmission
{
    public function execute(
        User $actor,
        AssignmentSubmission $submission,
        string $grade,
        ?string $feedback = null,
    ): AssignmentFeedback {
        if (! $actor->hasPermissionTo('learning.assignments.grade')) {
            throw new AuthorizationException;
        }

        $validated = Validator::make([
            'grade' => $grade,
            'feedback' => $feedback,
        ], [
            'grade' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $submission, $validated) {
            $submission = AssignmentSubmission::query()
                ->with('assignment.offering')
                ->lockForUpdate()
                ->findOrFail($submission->id);

            if (! $actor->hasPermissionTo('academics.structure.manage')
                && $submission->assignment->offering->instructor_id !== $actor->id) {
                throw new AuthorizationException;
            }

            if ($submission->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'submission' => 'Only submitted assignments can be graded.',
                ]);
            }

            $grade = BigDecimal::of($validated['grade'])->toScale(2);
            if ($grade->isNegative() || $grade->compareTo(BigDecimal::of('100')) > 0) {
                throw ValidationException::withMessages([
                    'grade' => 'The assignment grade must be between 0 and 100.',
                ]);
            }

            return AssignmentFeedback::query()->create([
                'assignment_submission_id' => $submission->id,
                'instructor_id' => $actor->id,
                'feedback' => $validated['feedback'],
                'grade' => $grade->__toString(),
                'maximum_grade' => '100.00',
            ]);
        });
    }
}
