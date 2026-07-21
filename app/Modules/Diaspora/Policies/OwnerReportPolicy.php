<?php

namespace App\Modules\Diaspora\Policies;

use App\Models\User;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Shortlet\Support\Access;

/** Owner reports are readable by the owning owner (or a manager). */
class OwnerReportPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function view(User $user, OwnerReport $report): bool
    {
        return Access::manages($user)
            || $report->owner_user_id === $user->id
            || Access::ownsUnit($user, $report->unit_id);
    }
}
