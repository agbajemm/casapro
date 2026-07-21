<?php

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\NetworkFlag;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Access\Models\WatchlistEntry;
use App\Modules\Access\Support\Access;
use App\Modules\AI\Contracts\PlateRegistry;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Real PlateRegistry over the B3 vehicle registry (binds over B6's stub). Plate
 * Glance vision may prefill a plate, but this only classifies a match for the
 * guard: the system never opens a barrier on vision alone (access.md 3.3,
 * checklist 15).
 */
class PlateRegistryService implements PlateRegistry
{
    /** The narrow AI seam shape (contract with B6). */
    public function match(int $estateId, string $plate): array
    {
        $result = $this->lookup($estateId, $plate);

        return [
            'matched' => $result['match'] !== 'unknown',
            'owner_label' => $result['owner']['name'] ?? null,
            'unit_label' => $result['unit']['label'] ?? null,
            'status' => $result['match'],
        ];
    }

    /**
     * The rich gate lookup (access.md 3.3).
     *
     * @return array<string,mixed>
     */
    public function lookup(int $estateId, string $plate): array
    {
        $norm = Access::normalizePlate($plate);

        $vehicle = Vehicle::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('plate_normalized', $norm)
            ->with('unit')
            ->first();

        $watchlist = WatchlistEntry::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('plate_normalized', $norm)
            ->first()
            ?? NetworkFlag::query()->where('plate_normalized', $norm)->first();

        if ($vehicle) {
            $owner = UnitOccupancy::withoutEstateScope()
                ->where('unit_id', $vehicle->unit_id)
                ->where('status', 'active')
                ->with('user')
                ->first();

            return [
                'match' => $watchlist ? 'watchlist' : 'resident_vehicle',
                'vehicle' => [
                    'plate' => $vehicle->plate,
                    'make' => $vehicle->make,
                    'model' => $vehicle->model,
                    'colour' => $vehicle->colour,
                ],
                'unit' => $vehicle->unit ? ['id' => $vehicle->unit->id, 'label' => $vehicle->unit->label] : null,
                'owner' => $owner?->user ? ['name' => $owner->user->name] : null,
                'watchlist' => $watchlist ? ['categories' => $watchlist->categories ?? [], 'note' => $watchlist->due_process_note] : null,
            ];
        }

        if ($watchlist) {
            return [
                'match' => 'watchlist',
                'vehicle' => null,
                'unit' => null,
                'owner' => null,
                'watchlist' => ['categories' => $watchlist->categories ?? [], 'note' => $watchlist->due_process_note],
            ];
        }

        return ['match' => 'unknown', 'vehicle' => null, 'unit' => null, 'owner' => null, 'watchlist' => null];
    }
}
