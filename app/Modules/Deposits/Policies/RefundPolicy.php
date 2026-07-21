<?php

namespace App\Modules\Deposits\Policies;

use App\Models\User;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Shortlet\Support\Access;

/** Refunds sit behind an approval gate plus step-up (enforced in the controller). */
class RefundPolicy
{
    public function create(User $user, Deposit $deposit): bool
    {
        return Access::manages($user);
    }
}
