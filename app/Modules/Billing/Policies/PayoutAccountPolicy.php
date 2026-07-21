<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\PayoutAccount;
use App\Modules\Billing\Support\Access;

/** Payout accounts redirect real money: only estate_admin/accountant, step-up gated. */
class PayoutAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::administersPayouts($user);
    }

    public function create(User $user): bool
    {
        return Access::administersPayouts($user);
    }

    public function view(User $user, PayoutAccount $account): bool
    {
        return Access::administersPayouts($user);
    }

    public function update(User $user, PayoutAccount $account): bool
    {
        return Access::administersPayouts($user);
    }
}
