<?php

namespace App\Domain\Admissions\Actions;

use App\Events\ApplicationApprovedAndStudentCreated;
use App\Models\Application;
use App\Models\Student;
use App\Models\StudentEnrolment;
use App\Models\StudentGuardian;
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
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($lockedApplication->student_id !== null) {
                return Student::query()->findOrFail($lockedApplication->student_id);
            }

            $applicant = $lockedApplication->applicant()->firstOrFail();
            if ($applicant->is_managed) {
                if ($applicant->guardian_user_id !== $lockedApplication->user_id) {
                    throw new AuthorizationException;
                }

                $student = Student::query()
                    ->where('applicant_profile_id', $applicant->id)
                    ->lockForUpdate()
                    ->first();

                if (! $student) {
                    $year = now()->format('Y');
                    do {
                        $number = 'KB-'.$year.'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
                    } while (Student::query()->where('student_number', $number)->exists());

                    $student = Student::query()->create([
                        'user_id' => null,
                        'guardian_user_id' => $lockedApplication->user_id,
                        'applicant_profile_id' => $applicant->id,
                        'application_id' => $lockedApplication->id,
                        'student_number' => $number,
                        'status' => 'active',
                        'admitted_at' => now(),
                    ]);
                    event(new ApplicationApprovedAndStudentCreated($student, $lockedApplication));
                }

                $enrolment = StudentEnrolment::query()
                    ->where('student_id', $student->id)
                    ->where('admission_programme_id', $lockedApplication->admission_programme_id)
                    ->where('academic_session_id', $lockedApplication->academic_session_id)
                    ->lockForUpdate()
                    ->first();

                if (! $enrolment) {
                    StudentEnrolment::query()->create([
                        'student_id' => $student->id,
                        'admission_programme_id' => $lockedApplication->admission_programme_id,
                        'academic_session_id' => $lockedApplication->academic_session_id,
                        'status' => 'active',
                        'enrolled_at' => now(),
                    ]);
                }

                $lockedApplication->update(['student_id' => $student->id]);
                $guardian = $lockedApplication->guardian_information ?? [];
                if (! blank($guardian['name'] ?? null)) {
                    StudentGuardian::query()->firstOrCreate(
                        [
                            'student_id' => $student->id,
                            'name' => $guardian['name'],
                            'relationship' => $guardian['relationship'] ?? '',
                        ],
                        [
                            'phone' => $guardian['phone'] ?? '',
                            'email' => $guardian['email'] ?? null,
                        ],
                    );
                }

                return $student;
            }

            $user = $applicant->user_id
                ? User::query()->lockForUpdate()->findOrFail($applicant->user_id)
                : User::query()->where('email', $applicant->email)->lockForUpdate()->first();

            if (! $user) {
                $user = User::query()->create([
                    'name' => trim($applicant->first_name.' '.$applicant->last_name),
                    'email' => $applicant->email,
                    'phone' => $applicant->phone,
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                    'activated_at' => now(),
                ]);
                $user->assignRole('Student');
            } else {
                $user->assignRole('Student');
            }

            if (blank($user->phone) && filled($applicant->phone)) {
                $user->forceFill(['phone' => $applicant->phone])->save();
            }

            $applicant->forceFill(['user_id' => $user->id])->save();

            $student = Student::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $student) {
                $year = now()->format('Y');
                do {
                    $number = 'KB-'.$year.'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
                } while (Student::query()->where('student_number', $number)->exists());

                $student = Student::query()->create([
                    'user_id' => $user->id,
                    'application_id' => $lockedApplication->id,
                    'student_number' => $number,
                    'status' => 'active',
                    'admitted_at' => now(),
                ]);
                event(new ApplicationApprovedAndStudentCreated($student, $lockedApplication));
            }

            $enrolment = StudentEnrolment::query()
                ->where('student_id', $student->id)
                ->where('admission_programme_id', $lockedApplication->admission_programme_id)
                ->where('academic_session_id', $lockedApplication->academic_session_id)
                ->lockForUpdate()
                ->first();

            if (! $enrolment) {
                StudentEnrolment::query()->create([
                    'student_id' => $student->id,
                    'admission_programme_id' => $lockedApplication->admission_programme_id,
                    'academic_session_id' => $lockedApplication->academic_session_id,
                    'status' => 'active',
                    'enrolled_at' => now(),
                ]);
            }

            $lockedApplication->update(['student_id' => $student->id]);
            $guardian = $lockedApplication->guardian_information ?? [];
            if (! blank($guardian['name'] ?? null)) {
                StudentGuardian::query()->firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'name' => $guardian['name'],
                        'relationship' => $guardian['relationship'] ?? '',
                    ],
                    [
                        'phone' => $guardian['phone'] ?? '',
                        'email' => $guardian['email'] ?? null,
                    ],
                );
            }

            return $student;
        });
    }
}
