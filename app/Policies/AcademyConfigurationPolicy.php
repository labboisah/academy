<?php

namespace App\Policies;

use App\Models\User;

class AcademyConfigurationPolicy
{
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('academics.configuration.manage');
    }
}
