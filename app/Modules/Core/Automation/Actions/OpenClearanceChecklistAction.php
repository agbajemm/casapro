<?php

namespace App\Modules\Core\Automation\Actions;

use App\Modules\Identity\Models\UnitOccupancy;

/**
 * On occupancy.closing: open the clearance checklist on the occupancy so the
 * close cannot finalize until debts, access media, and deposit are cleared.
 */
class OpenClearanceChecklistAction
{
    public function __invoke(array $params, ActionContext $context): array
    {
        $occupancyId = (int) $context->payload('occupancy_id');
        $occupancy = UnitOccupancy::withoutEstateScope()->find($occupancyId);

        if (! $occupancy) {
            return ['opened' => false];
        }

        if (empty($occupancy->clearance)) {
            $occupancy->clearance = UnitOccupancy::defaultClearance();
        }
        if ($occupancy->status === 'active') {
            $occupancy->status = 'closing';
        }
        $occupancy->save();

        return ['opened' => true, 'occupancy_id' => $occupancyId];
    }
}
