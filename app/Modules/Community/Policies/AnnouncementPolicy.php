<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Announcements feed (community.md). Any active member reads the feed; only
 * management posts (deny-by-default for everything else).
 */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function view(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return CommunityAccess::manages($user);
    }
}
