<?php

namespace App\Modules\Access\Support;

use App\Models\User;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;

/**
 * Shared authorization helpers for B3 (Access, Badge, WiFi) policies. Mirrors
 * B2's Access helper: management is the estate membership role from the
 * estate_user pivot; residents reach only units they hold an active occupancy on
 * (object-level ownership, SECURITY.md 6.2). Security-role staff operate the gate.
 */
class Access
{
    /** Roles that administer the estate perimeter and connectivity. */
    public const MANAGEMENT = ['estate_admin', 'estate_manager'];

    /** Roles that operate the Gate Station. */
    public const GATE = ['estate_admin', 'estate_manager', 'security'];

    /** Roles that manage networks and credentials. */
    public const FACILITY = ['estate_admin', 'estate_manager', 'facility'];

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

    public static function hasRole(User $user, array $roles, ?int $estateId = null): bool
    {
        return in_array(self::roleIn($user, $estateId), $roles, true);
    }

    public static function manages(User $user, ?int $estateId = null): bool
    {
        return self::hasRole($user, self::MANAGEMENT, $estateId);
    }

    public static function operatesGate(User $user, ?int $estateId = null): bool
    {
        return self::hasRole($user, self::GATE, $estateId);
    }

    public static function managesFacility(User $user, ?int $estateId = null): bool
    {
        return self::hasRole($user, self::FACILITY, $estateId);
    }

    public static function isMember(User $user, ?int $estateId = null): bool
    {
        return self::roleIn($user, $estateId) !== null;
    }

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

    /** Unit ids the user holds an active occupancy on (across estates when no id). */
    public static function occupiedUnitIds(User $user, ?int $estateId = null): array
    {
        $estateId ??= self::estateId();

        return UnitOccupancy::withoutEstateScope()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->when($estateId, fn ($q) => $q->where('estate_id', $estateId))
            ->pluck('unit_id')
            ->all();
    }

    /** Normalize a plate to the uppercased, punctuation-stripped comparison form. */
    public static function normalizePlate(string $plate): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plate) ?? '');
    }
}
