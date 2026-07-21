<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Broadcasts (community.md). Composing, previewing and sending are management-only
 * (estate_admin, estate_manager, accountant); residents never reach the compose
 * console (deny-by-default).
 */
class BroadcastPolicy
{
    public function viewAny(User $user): bool
    {
        return CommunityAccess::manages($user);
    }

    public function create(User $user): bool
    {
        return CommunityAccess::manages($user);
    }

    public function preview(User $user): bool
    {
        return CommunityAccess::manages($user);
    }

    public function send(User $user): bool
    {
        return CommunityAccess::manages($user);
    }
}
