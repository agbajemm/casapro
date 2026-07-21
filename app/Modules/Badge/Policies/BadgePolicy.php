<?php

namespace App\Modules\Badge\Policies;

use App\Models\User;
use App\Modules\Badge\Models\Badge;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Object-level ownership on badges (badge.md 2.1, SECURITY.md 6.2). A user reads
 * and rotates only badges bound to an occupancy they hold. NO-TENANT: resolved
 * from the occupancy, not X-Estate-Id.
 */
class BadgePolicy
{
    public function viewOwn(User $user, Badge $badge): bool
    {
        return $this->ownsOccupancy($user, $badge->occupancy_id);
    }

    public function rotate(User $user, Badge $badge): bool
    {
        return $this->ownsOccupancy($user, $badge->occupancy_id);
    }

    private function ownsOccupancy(User $user, int $occupancyId): bool
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('id', $occupancyId)
            ->where('user_id', $user->id)
            ->exists();
    }
}
