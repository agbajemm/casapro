<?php

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Models\AutomationRule;

/**
 * Estate automation rules (PLAYBOOK 7A). Admin/manager only.
 */
class AutomationRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function view(User $user, AutomationRule $rule): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function update(User $user, AutomationRule $rule): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function delete(User $user, AutomationRule $rule): bool
    {
        return $user->hasRole('estate_admin');
    }
}
