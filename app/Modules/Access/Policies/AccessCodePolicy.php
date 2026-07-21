<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Support\Access;

/**
 * Object-level ownership on access codes (SECURITY.md 6.2, checklist 6). A resident
 * creates/revokes only their own codes; management sees estate-wide.
 */
class AccessCodePolicy
{
    public function viewAny(User $user): bool
    {
        return Access::isMember($user);
    }

    public function create(User $user): bool
    {
        return Access::isMember($user);
    }

    public function view(User $user, AccessCode $code): bool
    {
        return $this->owns($user, $code) || Access::manages($user);
    }

    public function revoke(User $user, AccessCode $code): bool
    {
        return $this->owns($user, $code) || Access::manages($user);
    }

    private function owns(User $user, AccessCode $code): bool
    {
        return $code->created_by === $user->id
            || Access::occupiesUnit($user, $code->unit_id, $code->estate_id);
    }
}
