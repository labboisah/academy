<?php

namespace App\Domain\Admissions\Actions;

use App\Models\AdmissionProgramme;
use App\Models\ProgrammeFamily;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ConfigureProgrammeFamily
{
    /**
     * @param  array{name: string, code: string, application_fee: string, fee_currency: string, status: string, programme_ids: array<int, int|string>}  $data
     */
    public function execute(User $actor, ?ProgrammeFamily $family, array $data): ProgrammeFamily
    {
        if (! $actor->hasPermissionTo('admissions.configure')) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($family, $data): ProgrammeFamily {
            $family ??= new ProgrammeFamily;
            $family->fill([
                'name' => $data['name'],
                'code' => $data['code'],
                'application_fee' => $data['application_fee'],
                'fee_currency' => $data['fee_currency'],
                'status' => $data['status'],
            ])->save();

            $programmesToUnassign = AdmissionProgramme::query()
                ->where('programme_family_id', $family->id);
            if ($data['programme_ids'] !== []) {
                $programmesToUnassign->whereNotIn('id', $data['programme_ids']);
            }
            $programmesToUnassign->update(['programme_family_id' => null]);

            AdmissionProgramme::query()
                ->whereIn('id', $data['programme_ids'])
                ->update(['programme_family_id' => $family->id]);

            return $family->refresh();
        });
    }
}
