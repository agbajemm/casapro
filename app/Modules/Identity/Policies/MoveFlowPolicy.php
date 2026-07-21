<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Identity\Models\MoveFlow;

class MoveFlowPolicy
{
    public function view(User $user, MoveFlow $flow): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function advance(User $user, MoveFlow $flow): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager', 'facility']);
    }
}
