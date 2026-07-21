<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "delivery.collected" (deliveries.md 4). Payload: delivery_id,
 * unit_id, received_occupancy_id. Closes the delivery and records proof.
 */
class DeliveryCollected extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'delivery.collected';
    }
}
