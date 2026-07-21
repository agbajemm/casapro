<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Screening runs for gate/management; audited and tightly throttled (SEC-P2-12). */
class ScreeningPolicy
{
    public function run(User $user): bool
    {
        return Access::operatesGate($user);
    }
}
