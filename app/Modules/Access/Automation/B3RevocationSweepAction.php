<?php

namespace App\Modules\Access\Automation;

use App\Modules\Access\Services\RevocationSweepService;
use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Core\Automation\Actions\RevocationSweepAction;

/**
 * B3's decorator over B1's `revocation_sweep` action. Registered on the shared
 * ActionRegistry singleton at module boot so B1's stock "occupancy.closed:
 * revocation sweep" rule (AutomationSeeder) drives the real B3 revocations:
 * codes voided, badge revoked, WiFi credential visibility retired. Preserves B1's
 * own sweep-recorded audit by delegating to it first.
 */
class B3RevocationSweepAction
{
    public function __invoke(array $params, ActionContext $context): array
    {
        // Preserve B1's platform-level sweep audit row.
        $base = (new RevocationSweepAction)($params, $context);

        $occupancyId = (int) $context->payload('occupancy_id');
        $result = app(RevocationSweepService::class)->sweepOccupancy($occupancyId);

        return array_merge($base, ['b3' => $result]);
    }
}
