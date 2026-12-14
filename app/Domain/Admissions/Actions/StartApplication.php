<?php

namespace App\Domain\Admissions\Actions;

use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ProgrammeFamily;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StartApplication
{
    public function execute(
        User $actor,
        int $programmeFamilyId,
        int $programmeId,
        int $academicSessionId,
        ?int $managedApplicantProfileId = null,
    ): Application {
        if ($actor->status !== 'active') {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $programmeFamilyId, $programmeId, $academicSessionId, $managedApplicantProfileId): Application {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $family = ProgrammeFamily::query()
                ->where('status', 'active')
                ->findOrFail($programmeFamilyId);
            $programme = AdmissionProgramme::query()
                ->where('programme_family_id', $family->id)
                ->where('status', 'active')
                ->findOrFail($programmeId);
            $session = AcademicSession::query()
                ->where('status', 'active')
                ->findOrFail($academicSessionId);

            $managedProfile = null;
            if ($managedApplicantProfileId !== null) {
                $managedProfile = ApplicantProfile::query()
                    ->whereKey($managedApplicantProfileId)
                    ->where('guardian_user_id', $lockedActor->id)
                    ->where('is_managed', true)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $existingApplication = Application::query()
                ->where('user_id', $lockedActor->id)
                ->where('admission_programme_id', $programme->id)
                ->where('academic_session_id', $session->id)
                ->when(
                    $managedProfile,
                    fn ($query) => $query->where('applicant_profile_id', $managedProfile->id),
                    fn ($query) => $query->whereNull('applicant_profile_id'),
                )
                ->lockForUpdate()
                ->first();

            if ($existingApplication) {
                if (in_array($existingApplication->status, ['Awaiting Payment', 'In Progress'], true)) {
                    return $existingApplication;
                }

                throw ValidationException::withMessages([
                    'programme_id' => 'You already submitted an application for this programme and session.',
                ]);
            }

            if ($family->application_fee === null
                || BigDecimal::of((string) $family->application_fee)->isZero()
                || BigDecimal::of((string) $family->application_fee)->isNegative()) {
                throw ValidationException::withMessages([
                    'programme_family_id' => 'This programme family is not configured for application payments.',
                ]);
            }

            $application = Application::query()->create([
                'user_id' => $lockedActor->id,
                'applicant_profile_id' => $managedProfile?->id,
                'programme_family_id' => $family->id,
                'admission_programme_id' => $programme->id,
                'academic_session_id' => $session->id,
                'reference' => 'KBA-APP-'.Str::upper((string) Str::ulid()),
                'status' => 'Awaiting Payment',
                'application_fee' => $family->application_fee,
                'fee_currency' => $family->fee_currency,
            ]);

            $application->histories()->create([
                'from_status' => null,
                'to_status' => 'Awaiting Payment',
                'actor_id' => $lockedActor->id,
                'created_at' => now(),
            ]);

            return $application;
        });
    }
}
