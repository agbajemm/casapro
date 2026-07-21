<?php

namespace App\Modules\Deliveries\Automation;

use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Deliveries\Services\DeliverySettingService;

/**
 * ActionRegistry handler for M15's consumption of M1 occupancy.closed (deliveries.md
 * 4). A closed occupant is dropped from every auto_release_to_staff standing policy
 * so it can no longer be named a handover receiver. Registered on the shared
 * ActionRegistry as action type "delivery_staff_policy_purge"; a matching stock rule
 * (seeded per estate, REQUESTS filed for the platform AutomationSeeder) drives it.
 * Defense in depth: the badge check already denies a closed occupancy at handover.
 */
class DropClosedOccupantAction
{
    public function __invoke(array $params, ActionContext $context): array
    {
        $occupancyId = (int) $context->payload('occupancy_id');
        if ($occupancyId <= 0) {
            return ['dropped' => 0];
        }

        $dropped = app(DeliverySettingService::class)->dropClosedOccupant($occupancyId);

        return ['dropped' => $dropped];
    }
}
