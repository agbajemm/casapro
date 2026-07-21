<?php

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Community role gate. Reuses B2 Access for the estate_user pivot role lookup.
 * Managers (estate_admin, estate_manager, accountant) compose broadcasts, post
 * announcements, run polls, moderate the marketplace and edit the handbook; any
 * active member reads the feeds, votes and lists on the marketplace. A user with
 * no active membership (or occupancy) is not a member and is denied (community.md
 * abuse rules).
 */
class CommunityAccess
{
    public static function manages(User $user, ?int $estateId = null): bool
    {
        return Access::manages($user, $estateId);
    }

    /** Any active member of the estate (residents included). */
    public static function member(User $user, ?int $estateId = null): bool
    {
        if (Access::roleIn($user, $estateId) !== null) {
            return true;
        }

        // A stayer / unit occupant with no console role still counts as a member.
        return self::hasActiveOccupancy($user, $estateId);
    }

    /** The caller's active unit occupancy id in the estate, if any. */
    public static function activeUnitId(User $user, ?int $estateId = null): ?int
    {
        $estateId ??= Access::estateId();

        if (! $estateId) {
            return null;
        }

        $occupancy = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderBy('id')
            ->first();

        return $occupancy?->unit_id;
    }

    private static function hasActiveOccupancy(User $user, ?int $estateId): bool
    {
        $estateId ??= Access::estateId();

        if (! $estateId) {
            return false;
        }

        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }
}
