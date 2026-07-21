<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Identity\Models\Invitation;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function resend(User $user, Invitation $invitation): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function revoke(User $user, Invitation $invitation): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }
}
