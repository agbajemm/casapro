<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Polls / AGM voting (community.md). Any active member reads polls and results;
 * management creates and certifies. Certification is additionally step-up gated by
 * the RequireStepUp middleware on the route (deny-by-default).
 */
class PollPolicy
{
    public function viewAny(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function view(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function results(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return CommunityAccess::manages($user);
    }

    public function certify(User $user): bool
    {
        return CommunityAccess::manages($user);
    }
}
