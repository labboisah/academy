<?php

namespace App\Domain\Academics\Actions;

use App\Models\CourseOffering;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrolStudentInCourseOffering
{
    public function execute(
        User $actor,
        StudentEnrolment $studentEnrolment,
        CourseOffering $offering,
    ): StudentCourseEnrolment {
        return DB::transaction(function () use ($actor, $studentEnrolment, $offering) {
            $studentEnrolment = StudentEnrolment::query()
                ->lockForUpdate()
                ->findOrFail($studentEnrolment->id);
            $offering = CourseOffering::query()
                ->with('batch')
                ->lockForUpdate()
                ->findOrFail($offering->id);

            if ($studentEnrolment->student()->value('user_id') !== $actor->id
                && ! $actor->hasPermissionTo('academics.structure.manage')) {
                throw new AuthorizationException;
            }

            if ($studentEnrolment->status !== 'active' || $offering->status !== 'active') {
                throw ValidationException::withMessages([
                    'course_offering_id' => 'The student enrolment and offering must both be active.',
                ]);
            }

            if ($studentEnrolment->admission_programme_id !== $offering->batch->admission_programme_id
                || $studentEnrolment->academic_session_id !== $offering->batch->academic_session_id) {
                throw ValidationException::withMessages([
                    'course_offering_id' => 'The offering does not belong to the student programme and session.',
                ]);
            }

            $existing = StudentCourseEnrolment::query()
                ->where('student_enrolment_id', $studentEnrolment->id)
                ->where('course_offering_id', $offering->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->status !== 'active') {
                    throw ValidationException::withMessages([
                        'course_offering_id' => 'This course enrolment is inactive. Contact the registrar for assistance.',
                    ]);
                }

                return $existing;
            }

            $batch = $offering->batch()->lockForUpdate()->firstOrFail();
            if ($batch->capacity !== null) {
                $alreadyEnrolledInBatch = StudentCourseEnrolment::query()
                    ->where('student_enrolment_id', $studentEnrolment->id)
                    ->where('status', 'active')
                    ->whereHas('offering', fn ($query) => $query->where('academic_batch_id', $batch->id))
                    ->exists();
                $activeEnrolments = StudentCourseEnrolment::query()
                    ->where('status', 'active')
                    ->whereHas('offering', fn ($query) => $query->where('academic_batch_id', $batch->id))
                    ->distinct()
                    ->count('student_enrolment_id');

                if (! $alreadyEnrolledInBatch && $activeEnrolments >= $batch->capacity) {
                    throw ValidationException::withMessages([
                        'course_offering_id' => 'The academic batch has reached its enrolment capacity.',
                    ]);
                }
            }

            return StudentCourseEnrolment::query()->create([
                'student_enrolment_id' => $studentEnrolment->id,
                'course_offering_id' => $offering->id,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);
        });
    }
}
