<?php

namespace App\Modules\Deposits\Policies;

use App\Models\User;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Shortlet\Support\Access;

/**
 * Deposits: management administers; the resident/stayer party may read their own
 * deposit and post disputes. Object-level ownership scopes which deposits a
 * caller may open, never which fields appear (both sides see identical figures).
 */
class DepositPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function view(User $user, Deposit $deposit): bool
    {
        return Access::manages($user) || $this->isParty($user, $deposit);
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }

    public function collect(User $user, Deposit $deposit): bool
    {
        return Access::manages($user);
    }

    public function hold(User $user, Deposit $deposit): bool
    {
        return Access::manages($user);
    }

    /** Is the caller the resident/stayer counterpart of this deposit? */
    public function isParty(User $user, Deposit $deposit): bool
    {
        if ($deposit->occupancy_id && $deposit->occupancy?->user_id === $user->id) {
            return true;
        }

        if ($deposit->booking_id && $deposit->booking?->stayer_user_id === $user->id) {
            return true;
        }

        $unitId = $deposit->occupancy?->unit_id ?? $deposit->booking?->unit_id;

        return Access::occupiesUnit($user, $unitId);
    }
}
