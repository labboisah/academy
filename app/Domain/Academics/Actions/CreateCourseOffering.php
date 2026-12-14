<?php

namespace App\Domain\Academics\Actions;

use App\Models\AcademicBatch;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateCourseOffering
{
    public function execute(array $data, ?CourseOffering $offering = null): CourseOffering
    {
        $batch = AcademicBatch::query()->with('programme', 'session')->findOrFail($data['academic_batch_id']);
        $course = Course::query()->findOrFail($data['course_id']);

        if ($data['starts_on'] >= $data['ends_on']) {
            throw ValidationException::withMessages([
                'starts_on' => 'Offering start date must be before the end date.',
            ]);
        }

        if (! in_array($data['delivery_mode'], ['physical', 'online', 'hybrid'], true)) {
            throw ValidationException::withMessages([
                'delivery_mode' => 'Choose physical, online or hybrid.',
            ]);
        }

        if (isset($data['instructor_id']) && $data['instructor_id']) {
            $instructor = User::query()->findOrFail($data['instructor_id']);
            if (! $instructor->hasRole('Instructor') && ! $instructor->hasRole('Super Admin')) {
                throw ValidationException::withMessages([
                    'instructor_id' => 'The assigned user must be an instructor.',
                ]);
            }
        }

        return DB::transaction(function () use ($batch, $course, $data, $offering) {
            $record = $offering
                ? CourseOffering::query()->lockForUpdate()->findOrFail($offering->id)
                : new CourseOffering;

            if (
                $record->exists
                && $record->hasAcademicRecords()
                && (
                    (int) $record->course_id !== (int) $course->id
                    || (int) $record->academic_batch_id !== (int) $batch->id
                )
            ) {
                throw ValidationException::withMessages([
                    'course_id' => 'The course or batch cannot be changed after an offering has academic records.',
                ]);
            }

            $record->fill([
                'course_id' => $course->id,
                'academic_batch_id' => $batch->id,
                'instructor_id' => ($data['instructor_id'] ?? null) ?: null,
                'delivery_mode' => $data['delivery_mode'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
            ]);
            $record->status ??= 'active';
            $record->save();

            return $record;
        });
    }
}
