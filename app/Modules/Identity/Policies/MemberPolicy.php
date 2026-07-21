<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Household member / domestic staff management (identity.md 2.5). Object-level
 * ownership: only the primary resident of the occupancy (or admin/manager) may
 * register or remove members. This is the IDOR kill (SECURITY.md 6.2, b1 item 12):
 * a resident manages only members under their own occupancy.
 */
class MemberPolicy
{
    public function viewAny(User $user, UnitOccupancy $occupancy): bool
    {
        return $this->ownsOrManages($user, $occupancy);
    }

    public function create(User $user, UnitOccupancy $occupancy): bool
    {
        return $this->isPrimaryResident($user, $occupancy) || $this->manages($user);
    }

    public function delete(User $user, UnitOccupancy $occupancy): bool
    {
        return $this->isPrimaryResident($user, $occupancy) || $this->manages($user);
    }

    private function ownsOrManages(User $user, UnitOccupancy $occupancy): bool
    {
        return $this->isPrimaryResident($user, $occupancy) || $this->manages($user);
    }

    private function isPrimaryResident(User $user, UnitOccupancy $occupancy): bool
    {
        // The occupancy must be a top-level (non-member) occupancy held by the user.
        return $occupancy->user_id === $user->id && $occupancy->parent_occupancy_id === null;
    }

    private function manages(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }
}
