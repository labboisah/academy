<?php

namespace App\Domain\Certificates\Actions;

use App\Models\CertificateFinancialWaiver;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaiveFinancialObligation
{
    public function execute(User $actor, StudentEnrolment $enrolment, string $reason): CertificateFinancialWaiver
    {
        if (! $actor->hasPermissionTo('certificates.manage')) {
            throw new AuthorizationException;
        }
        validator(['reason' => $reason], ['reason' => ['required', 'string', 'max:1000']])->validate();

        return DB::transaction(function () use ($actor, $enrolment, $reason): CertificateFinancialWaiver {
            StudentEnrolment::query()->lockForUpdate()->findOrFail($enrolment->id);
            if (CertificateFinancialWaiver::query()
                ->where('student_enrolment_id', $enrolment->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'waiver' => 'A financial waiver is already recorded for this enrolment.',
                ]);
            }

            return CertificateFinancialWaiver::query()->create([
                'student_enrolment_id' => $enrolment->id,
                'authorized_by' => $actor->id,
                'reason' => $reason,
                'waived_at' => now(),
            ]);
        });
    }
}
