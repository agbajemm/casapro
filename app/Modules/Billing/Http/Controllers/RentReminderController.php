<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Http\Requests\UpdateRentReminderRequest;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rent reminder record powering the reminders engine (billing.md). Reads and
 * writes the rent columns on the occupancy (owned by Identity; B2 only uses the
 * existing columns, no schema change).
 */
class RentReminderController extends ApiController
{
    use HandlesModuleAuth;

    public function show(Request $request, int $occupancyId): JsonResponse
    {
        $occupancy = UnitOccupancy::find($occupancyId);

        if (! $occupancy) {
            return $this->error('not_found', 'Occupancy not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $occupancy)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->present($occupancy));
    }

    public function update(UpdateRentReminderRequest $request, int $occupancyId): JsonResponse
    {
        $occupancy = UnitOccupancy::find($occupancyId);

        if (! $occupancy) {
            return $this->error('not_found', 'Occupancy not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $occupancy)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $occupancy->forceFill([
            'rent_amount' => $data['rent_amount'],
            'rent_due_day' => $data['due_day'],
            'rent_frequency' => $data['frequency'],
        ])->save();

        return $this->data($this->present($occupancy));
    }

    private function present(UnitOccupancy $o): array
    {
        return [
            'occupancy_id' => $o->id,
            'unit_id' => $o->unit_id,
            'rent_amount' => (int) ($o->rent_amount ?? 0),
            'due_day' => $o->rent_due_day,
            'frequency' => $o->rent_frequency,
        ];
    }
}
