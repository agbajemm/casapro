<?php

namespace App\Modules\Deliveries\Seams\Concierge;

/**
 * Narrow read seam the M14/AI concierge binds its "Any deliveries for me?" tool to
 * (deliveries.md C4). Tenant- and user-scoped, returns lean DTOs only (no PII beyond
 * vendor/label). B10 owns the implementation; B6 binds its tool to this interface
 * (REQUESTS filed). Keeping it an interface preserves the token-lean tool-result
 * contract and the ownership boundary.
 */
interface DeliveriesQuery
{
    /**
     * Open deliveries (not yet collected) for the user's active units.
     *
     * @return array<int,array{id:int, status:string, vendor:?string, unit_label:?string, perishable:bool}>
     */
    public function openForUser(int $estateId, int $userId): array;
}
