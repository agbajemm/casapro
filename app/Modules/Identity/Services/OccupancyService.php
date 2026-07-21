<?php

namespace App\Modules\Identity\Services;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\OccupancyClosed;
use App\Modules\Core\Automation\Events\OccupancyClosing;
use App\Modules\Core\Automation\Events\OccupancyCreated;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Carbon;

/**
 * Occupancy lifecycle (identity.md 2.2, 3.3). Occupancies close, never delete.
 * Close opens a clearance checklist and finalizes only when every item passes;
 * the close fires occupancy.closed which drives the revocation sweep (M2/M3/M9).
 */
class OccupancyService
{
    public function __construct(private AuditWriter $audit, private AutomationDispatcher $automation) {}

    public function create(Unit $unit, array $data): UnitOccupancy
    {
        $occupancy = UnitOccupancy::create(array_merge($data, [
            'unit_id' => $unit->id,
            'status' => 'active',
            'starts_at' => $data['starts_at'] ?? now(),
        ]));

        $this->audit->write(
            action: 'occupancy.created',
            estateId: $occupancy->estate_id,
            actorId: auth()->id(),
            subjectType: 'unit_occupancy',
            subjectId: $occupancy->id,
            payload: ['unit_id' => $unit->id, 'role' => $occupancy->role],
        );

        $this->automation->dispatch(new OccupancyCreated($occupancy->estate_id, [
            'occupancy_id' => $occupancy->id,
            'unit_id' => $unit->id,
            'user_id' => $occupancy->user_id,
            'role' => $occupancy->role,
        ]));

        return $occupancy;
    }

    /**
     * Open or finalize a close. Returns the occupancy with its clearance state.
     *
     * @param  array<string,string>  $clearanceUpdates  item => state (passed|blocked|pending)
     */
    public function close(UnitOccupancy $occupancy, string $reason, ?string $effectiveAt, array $clearanceUpdates = []): UnitOccupancy
    {
        $firstClose = $occupancy->status === 'active';

        if ($firstClose) {
            $occupancy->status = 'closing';
            $occupancy->close_reason = $reason;
            $occupancy->clearance = UnitOccupancy::defaultClearance();
            $occupancy->save();

            $this->automation->dispatch(new OccupancyClosing($occupancy->estate_id, [
                'occupancy_id' => $occupancy->id,
            ]));
        }

        // Apply any clearance item updates from this call.
        if (! empty($clearanceUpdates)) {
            $clearance = $occupancy->clearance ?? UnitOccupancy::defaultClearance();
            foreach ($clearanceUpdates as $item => $state) {
                if (isset($clearance[$item])) {
                    $clearance[$item]['state'] = $state;
                }
            }
            $occupancy->clearance = $clearance;
            $occupancy->save();
        }

        // Finalize when every clearance item has passed.
        if ($this->clearancePassed($occupancy)) {
            $occupancy->status = 'closed';
            $occupancy->ends_at = $effectiveAt ? Carbon::parse($effectiveAt) : now();
            $occupancy->save();

            $this->audit->write(
                action: 'occupancy.closed',
                estateId: $occupancy->estate_id,
                actorId: auth()->id(),
                subjectType: 'unit_occupancy',
                subjectId: $occupancy->id,
                payload: ['reason' => $reason, 'ends_at' => $occupancy->ends_at->toIso8601String()],
            );

            $this->automation->dispatch(new OccupancyClosed($occupancy->estate_id, [
                'occupancy_id' => $occupancy->id,
                'ends_at' => $occupancy->ends_at->toIso8601String(),
            ]));
        }

        return $occupancy->refresh();
    }

    private function clearancePassed(UnitOccupancy $occupancy): bool
    {
        $clearance = $occupancy->clearance ?? [];
        if (empty($clearance)) {
            return false;
        }

        foreach ($clearance as $item) {
            if (($item['state'] ?? 'pending') !== 'passed') {
                return false;
            }
        }

        return true;
    }
}
