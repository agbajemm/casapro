<?php

namespace App\Modules\Diaspora\Policies;

use App\Models\User;
use App\Modules\Identity\Models\Unit;
use App\Modules\Shortlet\Support\Access;

/** Snapshot slots are visible only to the owning owner (or a manager). */
class OwnerSnapshotPolicy
{
    public function view(User $user, Unit $unit): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $unit->id);
    }
}
