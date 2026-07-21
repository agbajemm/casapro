<?php

namespace App\Modules\Shortlet\Seams\Support;

use App\Models\User;
use App\Modules\Core\Models\Estate;

/**
 * Shared helpers for the B5 integration adapters (Access/Badge/WiFi/Billing).
 *
 * The B3/B2 services these adapters delegate to require an acting User (created_by
 * + audit actorId). Check-in, checkout, and tour scheduling all run under an
 * authenticated manager, so auth()->user() is the authentic actor. A defensive
 * fallback resolves an estate admin/manager for the rare system/queued path so a
 * missing guard never fatals the delegation.
 */
trait ResolvesSeamActor
{
    /** The authenticated actor, or an estate admin/manager as a system fallback. */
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

    /** Parse the trailing numeric id a reference was minted with (for example "ac_123"). */
    private function idFromReference(string $reference): ?int
    {
        return preg_match('/(\d+)$/', $reference, $m) === 1 ? (int) $m[1] : null;
    }
}
