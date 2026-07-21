<?php

namespace App\Modules\Access\Services;

use App\Modules\Badge\Services\BadgeService;
use App\Modules\Wifi\Services\WifiCredentialService;

/**
 * The B3 revocation sweep (access.md 4, badge.md 4, wifi.md 4, checklist 7). On
 * occupancy.closed the server voids the occupant's active resident-owned codes,
 * revokes their badge, and retires their unit/stayer-scoped WiFi credential
 * visibility. Each sub-action writes its own audit row. Invoked from the shared
 * ActionRegistry `revocation_sweep` handler so B1's stock rule drives it.
 */
class RevocationSweepService
{
    public function __construct(
        private AccessCodeService $codes,
        private BadgeService $badges,
        private WifiCredentialService $wifi,
    ) {}

    /**
     * @return array{codes_voided:int, badges_revoked:int, credentials_retired:int}
     */
    public function sweepOccupancy(int $occupancyId): array
    {
        return [
            'codes_voided' => $this->codes->voidForOccupancy($occupancyId),
            'badges_revoked' => $this->badges->revokeForOccupancy($occupancyId),
            'credentials_retired' => $this->wifi->retireForOccupancy($occupancyId),
        ];
    }
}
