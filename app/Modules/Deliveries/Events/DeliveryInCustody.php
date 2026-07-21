<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "delivery.in_custody" (deliveries.md 4). Payload: delivery_id,
 * unit_id, custody_location. Reminds the resident, then re-reminds on a schedule
 * until collected.
 */
class DeliveryInCustody extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'delivery.in_custody';
    }
}
