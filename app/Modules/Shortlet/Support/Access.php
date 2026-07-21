<?php

namespace App\Modules\Shortlet\Support;

use App\Models\User;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;

/**
 * Shared authorization helpers for the B5 modules (Shortlet, Deposits, Tours,
 * Diaspora). Management is the estate membership role from the estate_user
 * pivot; owners and residents reach only units they hold an active occupancy on
 * (object-level ownership, SECURITY.md 6.2). Mirrors the B2 Access helper so B5
 * stays decoupled from B2 internals.
 */
class Access
{
    /** Roles that administer an estate (money, access, moderation). */
    public const MANAGEMENT = ['estate_admin', 'estate_manager', 'accountant'];

    /** Roles that moderate shortlet listings and schedule tours. */
    public const MANAGERS = ['estate_admin', 'estate_manager'];

    /** Occupancy roles that count as owning a unit (diaspora surface). */
    public const OWNER_ROLES = ['owner', 'diaspora_owner'];

    public static function estateId(): ?int
    {
        return app(TenantContext::class)->id();
    }

    public static function roleIn(User $user, ?int $estateId = null): ?string
    {
        $estateId ??= self::estateId();

        if (! $estateId) {
            return null;
        }

        $estate = $user->estates()
            ->wherePivot('status', 'active')
            ->where('estates.id', $estateId)
            ->first();

        return $estate?->pivot->role;
    }

    public static function memberOf(User $user, ?int $estateId = null): bool
    {
        return self::roleIn($user, $estateId) !== null;
    }

    public static function manages(User $user, ?int $estateId = null): bool
    {
        return in_array(self::roleIn($user, $estateId), self::MANAGEMENT, true);
    }

    /** Object-level: does the caller hold an active occupancy on this unit? */
    public static function occupiesUnit(User $user, ?int $unitId, ?int $estateId = null): bool
    {
        if (! $unitId) {
            return false;
        }

        $estateId ??= self::estateId();

        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('unit_id', $unitId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }

    /** Object-level: does the caller hold an active owner occupancy on this unit? */
    public static function ownsUnit(User $user, ?int $unitId, ?int $estateId = null): bool
    {
        if (! $unitId) {
            return false;
        }

        $estateId ??= self::estateId();

        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('unit_id', $unitId)
            ->where('user_id', $user->id)
            ->whereIn('role', self::OWNER_ROLES)
            ->where('status', 'active')
            ->exists();
    }

    /** Manager, or the owning owner of the unit. Gates shortlet check-in. */
    public static function managesOrOwnsUnit(User $user, ?int $unitId, ?int $estateId = null): bool
    {
        return self::manages($user, $estateId) || self::ownsUnit($user, $unitId, $estateId);
    }
}
