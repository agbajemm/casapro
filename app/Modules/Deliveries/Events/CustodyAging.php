<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "custody.aging" (deliveries.md 4). Payload: delivery_id, unit_id,
 * aged_hours. Fires past the aging threshold from the custody sweep; nudges the
 * manager and the resident.
 */
class CustodyAging extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'custody.aging';
    }
}
