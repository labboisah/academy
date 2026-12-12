<?php

namespace App\Domain\Admissions\Actions;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionApplication
{
    public function execute(User $actor, Application $application, string $status, ?string $reason = null): Application
    {
        $allowed = [
            'Draft' => ['Submitted'],
            'Submitted' => ['Under Review', 'Rejected'],
            'Under Review' => ['Approved', 'Rejected'],
            'Approved' => [],
            'Rejected' => [],
        ];

        if (! in_array($status, $allowed[$application->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition from {$application->status} to {$status}.",
            ]);
        }

        if (in_array($status, ['Under Review', 'Approved', 'Rejected'], true)
            && ! $actor->hasAnyPermission(['admissions.approve', 'admissions.reject'])) {
            throw new AuthorizationException;
        }

        if (in_array($status, ['Approved', 'Rejected'], true) && blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required for approval or rejection.',
            ]);
        }

        DB::transaction(function () use ($actor, $application, $status, $reason) {
            $from = $application->status;
            $application->forceFill([
                'status' => $status,
                'status_reason' => $reason,
                'reviewed_at' => in_array($status, ['Under Review', 'Approved', 'Rejected'], true) ? now() : $application->reviewed_at,
                'reviewed_by' => in_array($status, ['Under Review', 'Approved', 'Rejected'], true) ? $actor->id : $application->reviewed_by,
                'submitted_at' => $status === 'Submitted' ? now() : $application->submitted_at,
                'approved_at' => $status === 'Approved' ? now() : $application->approved_at,
                'rejected_at' => $status === 'Rejected' ? now() : $application->rejected_at,
            ])->save();

            $application->histories()->create([
                'from_status' => $from,
                'to_status' => $status,
                'reason' => $reason,
                'actor_id' => $actor->id,
                'created_at' => now(),
            ]);
        });

        return $application->refresh();
    }
}
