<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/** Service charge plans: managed by accountant/manager/admin (billing.md). */
class BillingPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }

    public function update(User $user): bool
    {
        return Access::manages($user);
    }
}
