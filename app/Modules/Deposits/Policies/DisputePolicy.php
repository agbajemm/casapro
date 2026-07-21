<?php

namespace App\Modules\Deposits\Policies;

use App\Models\User;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Shortlet\Support\Access;

/** Both sides read and post dispute notes on a deposit they are party to. */
class DisputePolicy
{
    public function view(User $user, Deposit $deposit): bool
    {
        return Access::manages($user) || app(DepositPolicy::class)->isParty($user, $deposit);
    }

    public function create(User $user, Deposit $deposit): bool
    {
        return Access::manages($user) || app(DepositPolicy::class)->isParty($user, $deposit);
    }
}
