<?php

namespace App\Modules\Billing\Support;

use App\Models\User;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;

/**
 * Shared authorization helpers for B2 policies. Management is the estate
 * membership role from the estate_user pivot (accountant, manager, admin);
 * residents reach only units they hold an active occupancy on (object-level
 * ownership, SECURITY.md 6.2). Used across Billing, Payments and Utilities.
 */
class Access
{
    /** Roles that administer money and utilities in an estate. */
    public const MANAGEMENT = ['estate_admin', 'estate_manager', 'accountant'];

    /** Roles that may administer payout destinations (a prime fraud target). */
    public const PAYOUT_ADMIN = ['estate_admin', 'accountant'];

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

    public static function manages(User $user, ?int $estateId = null): bool
    {
        return in_array(self::roleIn($user, $estateId), self::MANAGEMENT, true);
    }

    public static function administersPayouts(User $user, ?int $estateId = null): bool
    {
        return in_array(self::roleIn($user, $estateId), self::PAYOUT_ADMIN, true);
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
}
