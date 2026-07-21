<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Estate handbook (community.md). Any active member reads pages; only management
 * edits (deny-by-default).
 */
class HandbookPolicy
{
    public function viewAny(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function view(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function update(User $user): bool
    {
        return CommunityAccess::manages($user);
    }
}
