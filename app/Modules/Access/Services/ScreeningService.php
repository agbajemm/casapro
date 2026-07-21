<?php

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\NetworkFlag;
use App\Modules\Access\Models\WatchlistEntry;
use App\Modules\Access\Support\Access;

/**
 * Screening against the local watchlist and the global network_flags table
 * (access.md 2.5, 3.6, SEC-P2-12). Returns the minimal flag subset (categories,
 * scope, single due-process note) and no additional PII. Network flags are
 * advisory only, never an automatic barrier action: the guard applies due process.
 */
class ScreeningService
{
    /**
     * @return array{level:string, scope:string, categories:array, note:string}|null
     */
    public function screen(int $estateId, ?string $name = null, ?string $plate = null, ?string $phone = null): ?array
    {
        $plateNorm = $plate ? Access::normalizePlate($plate) : null;

        // Local estate watchlist first.
        $local = WatchlistEntry::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where(function ($q) use ($name, $plateNorm, $phone) {
                if ($name) {
                    $q->orWhere('name', $name);
                }
                if ($plateNorm) {
                    $q->orWhere('plate_normalized', $plateNorm);
                }
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            })
            ->first();

        if ($local) {
            return [
                'level' => 'local',
                'scope' => 'estate',
                'categories' => $local->categories ?? [],
                'note' => (string) $local->due_process_note,
            ];
        }

        // Global network flags (cross-estate, advisory).
        $network = NetworkFlag::query()
            ->where(function ($q) use ($name, $plateNorm, $phone) {
                if ($name) {
                    $q->orWhere('name', $name);
                }
                if ($plateNorm) {
                    $q->orWhere('plate_normalized', $plateNorm);
                }
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            })
            ->first();

        if ($network) {
            return [
                'level' => 'network',
                'scope' => 'network',
                'categories' => $network->categories ?? [],
                'note' => (string) $network->due_process_note,
            ];
        }

        return null;
    }
}
