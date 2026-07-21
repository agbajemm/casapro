<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;

/**
 * Estate role grants (identity.md 2.7). Only an estate_admin may grant or revoke
 * within their own estate; self-escalation is blocked in the controller. Grants
 * are step-up gated (RequireStepUp) and audited.
 */
class EstateRolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function grant(User $user): bool
    {
        return $user->hasRole('estate_admin');
    }

    public function revoke(User $user): bool
    {
        return $user->hasRole('estate_admin');
    }
}
