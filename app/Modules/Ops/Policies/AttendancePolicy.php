<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Attendance clock and reports (ops.md, checklist item 5). Role-gated. */
class AttendancePolicy
{
    public function clock(User $user): bool
    {
        return OpsAccess::operates($user);
    }

    public function report(User $user): bool
    {
        return OpsAccess::operates($user);
    }
}
