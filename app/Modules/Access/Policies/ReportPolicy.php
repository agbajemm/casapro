<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Entry/exit reports are management-only. */
class ReportPolicy
{
    public function view(User $user): bool
    {
        return Access::manages($user);
    }
}
