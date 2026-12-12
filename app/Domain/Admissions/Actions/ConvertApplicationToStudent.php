<?php

namespace App\Domain\Admissions\Actions;

use App\Events\ApplicationApprovedAndStudentCreated;
use App\Models\Application;
use App\Models\Student;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConvertApplicationToStudent
{
    public function execute(User $actor, Application $application): Student
    {
        if (! $actor->hasPermissionTo('admissions.approve')) {
            throw new AuthorizationException;
        }

        if ($application->status !== 'Approved') {
            throw ValidationException::withMessages([
                'application' => 'Only approved applications can be converted.',
            ]);
        }

        return DB::transaction(function () use ($application) {
            if ($application->student()->exists()) {
                return $application->student()->firstOrFail();
            }

            $applicant = $application->applicant()->firstOrFail();
            $user = $applicant->user_id
                ? User::query()->lockForUpdate()->findOrFail($applicant->user_id)
                : User::query()->where('email', $applicant->email)->lockForUpdate()->first();

            if (! $user) {
                $user = User::query()->create([
                    'name' => trim($applicant->first_name.' '.$applicant->last_name),
                    'email' => $applicant->email,
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                    'activated_at' => now(),
                ]);
                $user->assignRole('Student');
            } else {
                $user->syncRoles(['Student']);
            }

            $applicant->forceFill(['user_id' => $user->id])->save();

            $year = now()->format('Y');
            do {
                $number = 'KB-'.$year.'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
            } while (Student::query()->where('student_number', $number)->exists());

            $student = Student::query()->create([
                'user_id' => $user->id,
                'application_id' => $application->id,
                'student_number' => $number,
                'status' => 'active',
                'admitted_at' => now(),
            ]);

            StudentEnrolment::query()->create([
                'student_id' => $student->id,
                'admission_programme_id' => $application->admission_programme_id,
                'academic_session_id' => $application->academic_session_id,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);

            event(new ApplicationApprovedAndStudentCreated($student, $application));

            return $student;
        });
    }
}
