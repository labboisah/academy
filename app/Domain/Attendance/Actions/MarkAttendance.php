<?php

namespace App\Domain\Attendance\Actions;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\StudentCourseEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkAttendance
{
    public function execute(
        User $actor,
        AttendanceSession $session,
        StudentCourseEnrolment $courseEnrolment,
        string $status,
        ?string $note = null,
    ): AttendanceRecord {
        if (! $actor->hasPermissionTo('attendance.mark')
            && ! $actor->hasPermissionTo('attendance.manage')) {
            throw new AuthorizationException;
        }

        if (! $actor->hasPermissionTo('attendance.manage')
            && $session->offering()->value('instructor_id') !== $actor->id) {
            throw new AuthorizationException;
        }

        if (! in_array($status, ['Present', 'Absent', 'Late', 'Excused'], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid attendance status.']);
        }

        if ($session->course_offering_id !== $courseEnrolment->course_offering_id) {
            throw ValidationException::withMessages([
                'student_course_enrolment_id' => 'The student is not enrolled in this course offering.',
            ]);
        }

        if ($courseEnrolment->status !== 'active') {
            throw ValidationException::withMessages([
                'student_course_enrolment_id' => 'The course enrolment is not active.',
            ]);
        }

        return DB::transaction(function () use ($actor, $session, $courseEnrolment, $status, $note) {
            $existing = AttendanceRecord::query()
                ->where('attendance_session_id', $session->id)
                ->where('student_course_enrolment_id', $courseEnrolment->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'student_course_enrolment_id' => 'Attendance is already marked for this student and session.',
                ]);
            }

            return AttendanceRecord::query()->create([
                'attendance_session_id' => $session->id,
                'student_course_enrolment_id' => $courseEnrolment->id,
                'status' => $status,
                'note' => $note,
                'marked_by' => $actor->id,
                'marked_at' => now(),
            ]);
        });
    }
}
