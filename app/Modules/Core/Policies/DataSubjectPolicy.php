<?php

namespace App\Modules\Core\Policies;

use App\Models\User;

/**
 * NDPR admin anonymization (core.md 2.7). estate_admin only.
 */
class DataSubjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('estate_admin');
    }

    public function anonymize(User $user): bool
    {
        return $user->hasRole('estate_admin');
    }
}
