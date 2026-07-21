<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Support\Access;

/** Gate logs are visible to gate/management; export is step-up gated management. */
class GateLogPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function view(User $user, GateLog $log): bool
    {
        return Access::operatesGate($user);
    }

    public function export(User $user): bool
    {
        return Access::manages($user);
    }
}
