<?php

namespace App\Modules\Deliveries\Seams;

/**
 * Narrow seam over the M3 badge check for custody handover (deliveries.md 3.4,
 * SECURITY.md 17.3). The badge_token presented at handover must HMAC-verify, be
 * ACTIVE, belong to the supplied receiving_occupancy_id, and that occupancy must be
 * an active registered occupant (M1) of the delivery's unit. A receiver failing any
 * of these is rejected: the controller answers 403 and audits the attempt. B10 never
 * touches the badges table; it asks this seam for a yes/no plus the receiver name.
 */
interface BadgeHandoverVerifier
{
    /**
     * @return array{ok:bool, reason:?string, name:?string, user_id:?int}
     *                                                                    reason on failure: invalid_badge | wrong_occupant | not_unit_occupant
     */
    public function verify(int $estateId, string $badgeToken, int $receivingOccupancyId, int $unitId): array;
}
