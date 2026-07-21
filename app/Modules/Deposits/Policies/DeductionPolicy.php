<?php

namespace App\Modules\Deposits\Policies;

use App\Models\User;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Shortlet\Support\Access;

/** Only management posts or removes deductions (evidence-backed, audited). */
class DeductionPolicy
{
    public function create(User $user, Deposit $deposit): bool
    {
        return Access::manages($user);
    }

    public function delete(User $user, Deposit $deposit): bool
    {
        return Access::manages($user);
    }
}
