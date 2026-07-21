<?php

namespace App\Modules\Shortlet\Policies;

use App\Models\User;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Support\Access;

/** Owner opts a unit in; manager moderates. Object-level ownership per unit. */
class ShortletListingPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function view(User $user, ShortletListing $listing): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $listing->unit_id);
    }

    public function create(User $user): bool
    {
        // Owner opt-in for a unit they own (unit ownership re-checked in the request).
        return Access::memberOf($user);
    }

    public function update(User $user, ShortletListing $listing): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $listing->unit_id);
    }

    public function submit(User $user, ShortletListing $listing): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $listing->unit_id);
    }

    public function moderate(User $user, ShortletListing $listing): bool
    {
        return Access::manages($user);
    }
}
