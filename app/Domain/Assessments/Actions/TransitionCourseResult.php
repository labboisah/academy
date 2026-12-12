<?php

namespace App\Domain\Assessments\Actions;

use App\Models\CourseResult;
use App\Models\ResultCorrection;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionCourseResult
{
    public function execute(User $actor, CourseResult $result, string $status, ?string $reason = null): CourseResult
    {
        return DB::transaction(function () use ($actor, $result, $status, $reason) {
            $result = CourseResult::query()->lockForUpdate()->findOrFail($result->id);
            $fromStatus = $result->status;
            $allowed = [
                'draft' => ['submitted'],
                'submitted' => ['approved'],
                'approved' => ['published'],
                'published' => [],
            ];

            if (! in_array($status, $allowed[$fromStatus] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid result workflow transition.',
                ]);
            }

            if ($status === 'submitted' && ! $actor->hasPermissionTo('academics.results.submit')) {
                throw new AuthorizationException;
            }
            if ($status === 'submitted' && ! $actor->hasPermissionTo('academics.structure.manage')) {
                $result->loadMissing('studentCourseEnrolment.offering');

                if ($result->studentCourseEnrolment->offering->instructor_id !== $actor->id) {
                    throw new AuthorizationException;
                }
            }
            if ($status === 'approved' && ! $actor->hasPermissionTo('academics.results.approve')) {
                throw new AuthorizationException;
            }
            if ($status === 'approved' && $result->submitted_by === $actor->id) {
                throw new AuthorizationException;
            }
            if ($status === 'published' && ! $actor->hasPermissionTo('academics.results.publish')) {
                throw new AuthorizationException;
            }

            $result->status = $status;
            if ($status === 'submitted') {
                $result->submitted_by = $actor->id;
            }
            if ($status === 'approved') {
                $result->approved_by = $actor->id;
                $result->approved_at = now();
            }
            if ($status === 'published') {
                $result->published_at = now();
            }
            $result->save();

            if ($reason) {
                ResultCorrection::query()->create([
                    'course_result_id' => $result->id,
                    'from_score' => $result->raw_score,
                    'to_score' => $result->raw_score,
                    'from_status' => $fromStatus,
                    'to_status' => $status,
                    'reason' => $reason,
                    'corrected_by' => $actor->id,
                    'approved_by' => $status === 'approved' ? $actor->id : null,
                    'created_at' => now(),
                ]);
            }

            return $result->refresh();
        });
    }
}
