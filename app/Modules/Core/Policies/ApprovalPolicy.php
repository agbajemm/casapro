<?php

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Models\Approval;

/**
 * Approvals inbox (PLAYBOOK 7A). Console roles view; decide requires the
 * approval's required_role (or estate_admin).
 */
class ApprovalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager', 'accountant', 'facility']);
    }

    public function decide(User $user, Approval $approval): bool
    {
        return $user->hasRole('estate_admin') || $user->hasRole($approval->required_role);
    }
}
