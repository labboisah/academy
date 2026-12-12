<?php

namespace App\Domain\Identity\Actions;

use App\Models\ActivityAuditLog;
use App\Models\User;

class RecordActivity
{
    public function execute(?User $actor, string $action, ?object $subject = null, array $metadata = []): ActivityAuditLog
    {
        return ActivityAuditLog::query()->create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
        ]);
    }
}
