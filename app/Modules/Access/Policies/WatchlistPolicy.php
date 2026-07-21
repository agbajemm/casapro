<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Watchlist reads for gate/management; writes for management. */
class WatchlistPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }

    public function delete(User $user): bool
    {
        return Access::manages($user);
    }
}
