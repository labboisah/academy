<?php

namespace App\Domain\Admissions\Actions;

use App\Models\Application;
use App\Models\User;
use App\Notifications\Admissions\ApplicationApprovedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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

        $shouldNotifyApproval = $status === 'Approved' && $application->status !== 'Approved';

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

        $application = $application->refresh();

        if ($shouldNotifyApproval) {
            $application->loadMissing(['applicant', 'programme', 'session', 'user']);
            $email = $application->applicant?->email ?: $application->user?->email;
            $phone = $application->applicant?->phone ?: $application->user?->phone;
            $notification = null;
            if (is_string($email) && $email !== '') {
                $notification = Notification::route('mail', $email);
            }
            if (is_string($phone) && $phone !== '') {
                $notification = $notification
                    ? $notification->route('sms', $phone)
                    : Notification::route('sms', $phone);
            }
            if ($notification !== null) {
                $notification->notify((new ApplicationApprovedNotification($application))->afterCommit());
            }
        }

        return $application;
    }
}
