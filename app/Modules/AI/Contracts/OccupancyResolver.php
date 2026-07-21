<?php

namespace App\Modules\AI\Contracts;

use App\Models\User;

/**
 * Seam: resolves the caller's own occupancy footprint so tools can re-run the
 * object-ownership check the REST controllers would (SEC-P2-14). Backed by the
 * canonical Identity occupancy data. A model naming another unit cannot widen
 * scope: mutating tools only act on a unit this resolver confirms the caller
 * occupies.
 */
interface OccupancyResolver
{
    /** @return array<int, array{unit_id:int, unit_label:?string, role:string}> */
    public function activeUnitsFor(User $user, int $estateId): array;

    public function occupiesUnit(User $user, int $estateId, int $unitId): bool;

    /** The caller's single "home" unit id, when unambiguous, else null. */
    public function primaryUnitId(User $user, int $estateId): ?int;
}
