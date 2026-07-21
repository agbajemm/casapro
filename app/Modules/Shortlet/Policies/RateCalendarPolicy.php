<?php

namespace App\Modules\Shortlet\Policies;

use App\Models\User;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Support\Access;

/** Rate calendar reads/writes scoped to the listing's owning owner or a manager. */
class RateCalendarPolicy
{
    public function view(User $user, ShortletListing $listing): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $listing->unit_id);
    }

    public function update(User $user, ShortletListing $listing): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $listing->unit_id);
    }
}
