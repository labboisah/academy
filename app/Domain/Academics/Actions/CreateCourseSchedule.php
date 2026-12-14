<?php

namespace App\Domain\Academics\Actions;

use App\Models\Classroom;
use App\Models\CourseOffering;
use App\Models\CourseSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateCourseSchedule
{
    public function execute(array $data, ?CourseSchedule $schedule = null): CourseSchedule
    {
        $offering = CourseOffering::query()->with('batch', 'instructor')->findOrFail($data['course_offering_id']);
        $day = (int) $data['day_of_week'];

        if ($day < 0 || $day > 6) {
            throw ValidationException::withMessages(['day_of_week' => 'Day of week must be between 0 and 6.']);
        }
        if ($data['starts_at'] >= $data['ends_at']) {
            throw ValidationException::withMessages(['starts_at' => 'Start time must be before end time.']);
        }

        $conflictQuery = CourseSchedule::query()
            ->where('day_of_week', $day)
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at'])
            ->where('course_offering_id', '!=', $offering->id);
        if ($schedule !== null) {
            $conflictQuery->whereKeyNot($schedule->id);
        }

        $conflict = $conflictQuery
            ->where(function ($query) use ($offering, $data) {
                $added = false;
                if ($offering->instructor_id) {
                    $query->whereHas('offering', function ($offeringQuery) use ($offering) {
                        $offeringQuery->where('instructor_id', $offering->instructor_id);
                    });
                    $added = true;
                }
                if (! empty($data['classroom_id'])) {
                    if ($added) {
                        $query->orWhere('classroom_id', $data['classroom_id']);
                    } else {
                        $query->where('classroom_id', $data['classroom_id']);
                    }
                }
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'starts_at' => 'The instructor or classroom has a schedule conflict.',
            ]);
        }

        if (! empty($data['classroom_id'])) {
            $classroom = Classroom::query()->findOrFail($data['classroom_id']);
            $studentCount = $offering->studentEnrolments()->where('status', 'active')->count();
            if ($classroom->capacity !== null && $studentCount > $classroom->capacity) {
                throw ValidationException::withMessages([
                    'classroom_id' => 'The classroom capacity is below the active enrolment count.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $day, $offering, $schedule): CourseSchedule {
            $record = $schedule === null
                ? new CourseSchedule
                : CourseSchedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $record->fill([
                'course_offering_id' => $offering->id,
                'classroom_id' => $data['classroom_id'] ?? null,
                'day_of_week' => $day,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'meeting_url' => $data['meeting_url'] ?? null,
            ])->save();

            return $record;
        });
    }
}
