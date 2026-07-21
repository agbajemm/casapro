<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/** Billing cycles: management only (billing.md). */
class BillingCyclePolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }
}
