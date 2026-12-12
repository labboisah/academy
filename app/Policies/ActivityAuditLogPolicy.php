<?php

namespace App\Policies;

use App\Models\ActivityAuditLog;
use App\Models\User;

class ActivityAuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('audit.view');
    }

    public function view(User $user, ActivityAuditLog $auditLog): bool
    {
        return $user->hasPermissionTo('audit.view');
    }
}
