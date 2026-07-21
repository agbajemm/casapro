<?php

namespace App\Modules\Ops\Support;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/**
 * Operations role gate. Reuses B2 Access for the estate_user pivot role lookup and
 * adds the facility/security operations roles that B2 does not model. Object access
 * to staff, vendors, attendance, incidents and SOS is gated to operations roles;
 * a plain resident is denied (checklist items 5 and 6).
 */
class OpsAccess
{
    /** Roles that run the operations console (see and act on ops objects). */
    public const OPERATIONS = ['estate_admin', 'estate_manager', 'accountant', 'facility', 'security'];

    /** Roles that answer SOS and run musters. */
    public const SECURITY = ['estate_admin', 'estate_manager', 'security'];

    /** Roles that manage assets, tickets, vendors, staff. */
    public const FACILITY = ['estate_admin', 'estate_manager', 'facility'];

    public static function operates(User $user, ?int $estateId = null): bool
    {
        return in_array(Access::roleIn($user, $estateId), self::OPERATIONS, true);
    }

    public static function security(User $user, ?int $estateId = null): bool
    {
        return in_array(Access::roleIn($user, $estateId), self::SECURITY, true);
    }

    public static function facility(User $user, ?int $estateId = null): bool
    {
        return in_array(Access::roleIn($user, $estateId), self::FACILITY, true);
    }

    /** Any active member of the estate (residents included). */
    public static function member(User $user, ?int $estateId = null): bool
    {
        return Access::roleIn($user, $estateId) !== null;
    }
}
