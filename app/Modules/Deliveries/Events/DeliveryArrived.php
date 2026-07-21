<?php

namespace App\Modules\Deliveries\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "delivery.arrived" (deliveries.md 4). Payload: delivery_id, unit_id,
 * kind, perishable. Notifies the resident on all opted rails; a perishable arrival
 * joins the Addendum B urgent set (category access) and bypasses quiet hours. It
 * NEVER grants entry: it prompts resident approval or a standing drop policy.
 */
class DeliveryArrived extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'delivery.arrived';
    }
}
