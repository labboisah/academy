<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateAccountStatus
{
    public function __construct(private readonly RecordActivity $activity) {}

    public function execute(User $actor, User $target, string $status, ?string $reason = null): User
    {
        if (! in_array($status, ['active', 'suspended'], true)) {
            throw new \InvalidArgumentException('Invalid account status.');
        }

        if (! $actor->can('users.manage') && ! $actor->hasRole('Super Admin')) {
            throw new AuthorizationException;
        }

        if ($target->hasRole('Super Admin') && ! $actor->hasRole('Super Admin')) {
            throw new AuthorizationException;
        }

        if ($actor->is($target) && $status === 'suspended') {
            throw new AuthorizationException('An account cannot suspend itself.');
        }

        DB::transaction(function () use ($actor, $target, $status, $reason) {
            $target->forceFill([
                'status' => $status,
                'activated_at' => $status === 'active' ? now() : $target->activated_at,
                'suspended_at' => $status === 'suspended' ? now() : null,
            ])->save();

            $this->activity->execute(
                $actor,
                'account.status_changed',
                $target,
                [
                    'status' => $status,
                    'reason' => $reason,
                ],
            );
        });

        return $target->refresh();
    }
}
