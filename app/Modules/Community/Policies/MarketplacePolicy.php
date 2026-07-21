<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\MarketplaceListing;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Community marketplace (community.md, checklist item 16). Any active member browses
 * and lists; the seller or a moderator deletes; management moderates. Detail
 * visibility of hidden/removed listings is enforced in the controller.
 */
class MarketplacePolicy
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
        return CommunityAccess::member($user);
    }

    public function report(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function moderate(User $user): bool
    {
        return CommunityAccess::manages($user);
    }

    /** Owner (seller) or a moderator may delete. */
    public function delete(User $user, MarketplaceListing $listing): bool
    {
        return (int) $listing->seller_id === (int) $user->id
            || CommunityAccess::manages($user, (int) $listing->estate_id);
    }
}
