<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Preventive maintenance schedules (ops.md). Facility roles manage. */
class MaintenanceSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return OpsAccess::operates($user);
    }

    public function create(User $user): bool
    {
        return OpsAccess::facility($user);
    }

    public function update(User $user): bool
    {
        return OpsAccess::facility($user);
    }
}
