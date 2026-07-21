<?php

namespace App\Modules\Deliveries\Seams\Concierge;

/**
 * Narrow action seam the M14/AI concierge binds its "hold my next delivery at the
 * gate" tool to (deliveries.md C4). Tenant- and user-scoped; it only sets the
 * resident's own hold preference and never grants entry. B10 owns the
 * implementation; B6 binds its tool (REQUESTS filed).
 */
interface DeliveryActions
{
    /**
     * Ask the gate to hold the user's next open delivery (or a specific one).
     *
     * @return array{held:bool, delivery_id:?int}
     */
    public function holdNext(int $estateId, int $userId, ?int $deliveryId = null): array;
}
