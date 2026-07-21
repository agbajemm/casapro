<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Models\User;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Default OccupancyResolver backed by the canonical Identity occupancy data
 * (already built in Phase 0). This is the object-ownership authority for the
 * concierge tools: a unit the caller does not actively occupy is never in scope.
 */
class OccupancyResolverStub implements OccupancyResolver
{
    public function activeUnitsFor(User $user, int $estateId): array
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with(['unit' => fn ($q) => $q->withoutGlobalScope('estate')])
            ->get()
            ->map(fn (UnitOccupancy $o) => [
                'unit_id' => (int) $o->unit_id,
                'unit_label' => $o->unit?->label,
                'role' => (string) $o->role,
            ])
            ->all();
    }

    public function occupiesUnit(User $user, int $estateId, int $unitId): bool
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $user->id)
            ->where('unit_id', $unitId)
            ->where('status', 'active')
            ->exists();
    }

    public function primaryUnitId(User $user, int $estateId): ?int
    {
        $units = $this->activeUnitsFor($user, $estateId);

        return count($units) === 1 ? $units[0]['unit_id'] : ($units[0]['unit_id'] ?? null);
    }
}
