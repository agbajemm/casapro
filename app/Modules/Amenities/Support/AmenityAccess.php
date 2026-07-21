<?php

namespace App\Modules\Amenities\Support;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/**
 * Amenities role gate. Reuses B2 Access for the estate_user pivot role lookup.
 * Managers run the registry, rules, console lists and reports; any active member
 * books; front-desk/security operations roles scan QR check-ins.
 */
class AmenityAccess
{
    /** Roles that run the amenities console (registry, rules, reservation list, reports). */
    public const MANAGEMENT = ['estate_admin', 'estate_manager', 'accountant'];

    /** Roles that operate the amenity (scan a QR check-in at the door). */
    public const OPERATIONS = ['estate_admin', 'estate_manager', 'accountant', 'facility', 'security'];

    public static function manages(User $user, ?int $estateId = null): bool
    {
        return in_array(Access::roleIn($user, $estateId), self::MANAGEMENT, true);
    }

    public static function operates(User $user, ?int $estateId = null): bool
    {
        return in_array(Access::roleIn($user, $estateId), self::OPERATIONS, true);
    }

    /** Any active member of the estate (residents included). */
    public static function member(User $user, ?int $estateId = null): bool
    {
        return Access::roleIn($user, $estateId) !== null;
    }
}
