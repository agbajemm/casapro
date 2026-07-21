<?php

namespace App\Modules\Deliveries\Seams\Support;

use App\Models\User;
use App\Modules\Core\Models\Estate;

/**
 * Shared helper for the B10 integration adapters (Access code mint, Badge check).
 * The B3 services these adapters delegate to require an acting User (created_by +
 * audit actorId). Expecting a delivery runs under the authenticated resident and
 * handover under the authenticated guard, so auth()->user() is the authentic actor.
 * A defensive fallback resolves an estate admin/manager for the rare system path so
 * a missing actor never fatals the delegation.
 */
trait ResolvesSeamActor
{
    private function seamActor(int $estateId): User
    {
        $user = auth()->user();
        if ($user instanceof User) {
            return $user;
        }

        $fallback = Estate::find($estateId)?->members()
            ->wherePivotIn('role', ['estate_admin', 'estate_manager', 'owner'])
            ->first();

        return $fallback instanceof User ? $fallback : User::query()->firstOrFail();
    }
}
