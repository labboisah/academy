<?php

namespace App\Domain\Attendance\Actions;

use App\Models\AttendanceRecord;

class CalculateAttendancePercentage
{
    public function execute(int $studentCourseEnrolmentId): array
    {
        $records = AttendanceRecord::query()
            ->where('student_course_enrolment_id', $studentCourseEnrolmentId)
            ->get();
        $total = $records->count();

        if ($total === 0) {
            return ['total' => 0, 'present' => 0, 'percentage' => '0.00'];
        }

        $present = $records->whereIn('status', ['Present', 'Late'])->count();
        $percentage = number_format(($present / $total) * 100, 2, '.', '');

        return [
            'total' => $total,
            'present' => $present,
            'percentage' => $percentage,
        ];
    }
}
