<?php

namespace App\Domain\Communication\Actions;

use App\Jobs\Communication\DeliverAnnouncementEmail;
use App\Models\CommunicationDelivery;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RetryCommunicationDelivery
{
    public function execute(User $actor, CommunicationDelivery $delivery): CommunicationDelivery
    {
        if (! $actor->hasPermissionTo('communication.announcements.manage')) {
            throw new AuthorizationException;
        }
        if ($delivery->channel !== 'email' || $delivery->status !== 'failed') {
            throw ValidationException::withMessages([
                'delivery' => 'Only failed email deliveries can be retried.',
            ]);
        }

        return DB::transaction(function () use ($delivery): CommunicationDelivery {
            $lockedDelivery = CommunicationDelivery::query()->lockForUpdate()->findOrFail($delivery->id);
            if ($lockedDelivery->channel !== 'email' || $lockedDelivery->status !== 'failed') {
                throw ValidationException::withMessages([
                    'delivery' => 'Only failed email deliveries can be retried.',
                ]);
            }
            $lockedDelivery->update([
                'status' => 'pending',
                'attempts' => 0,
                'last_error' => null,
            ]);
            DeliverAnnouncementEmail::dispatch($lockedDelivery->id)->afterCommit();

            return $lockedDelivery->refresh();
        });
    }
}
