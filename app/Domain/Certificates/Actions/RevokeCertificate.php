<?php

namespace App\Domain\Certificates\Actions;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RevokeCertificate
{
    public function execute(User $actor, Certificate $certificate, string $reason): Certificate
    {
        if (! $actor->hasPermissionTo('certificates.manage')) {
            throw new AuthorizationException;
        }
        validator(['reason' => $reason], ['reason' => ['required', 'string', 'max:1000']])->validate();

        return DB::transaction(function () use ($actor, $certificate, $reason): Certificate {
            $lockedCertificate = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);
            if ($lockedCertificate->status !== 'issued') {
                throw ValidationException::withMessages([
                    'certificate' => 'Only an issued certificate can be revoked.',
                ]);
            }

            $lockedCertificate->update([
                'status' => 'revoked',
                'active_student_enrolment_id' => null,
                'revoked_by' => $actor->id,
                'revoked_at' => now(),
                'revocation_reason' => $reason,
            ]);

            return $lockedCertificate->refresh();
        });
    }
}
