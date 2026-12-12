<?php

namespace App\Domain\Attendance\Actions;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectAttendance
{
    public function execute(User $actor, AttendanceRecord $record, string $status, string $reason): AttendanceRecord
    {
        if (! $actor->hasPermissionTo('attendance.correct')) {
            throw new AuthorizationException;
        }

        if (! in_array($status, ['Present', 'Absent', 'Late', 'Excused'], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid attendance status.']);
        }
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'A correction reason is required.']);
        }

        return DB::transaction(function () use ($actor, $record, $status, $reason) {
            $record = AttendanceRecord::query()->lockForUpdate()->findOrFail($record->id);
            $from = $record->status;

            $record->update([
                'status' => $status,
                'marked_by' => $actor->id,
                'marked_at' => now(),
            ]);

            $record->corrections()->create([
                'from_status' => $from,
                'to_status' => $status,
                'reason' => $reason,
                'corrected_by' => $actor->id,
                'created_at' => now(),
            ]);

            return $record->refresh();
        });
    }
}
