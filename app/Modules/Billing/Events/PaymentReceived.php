<?php

namespace App\Modules\Billing\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "payment.received" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class PaymentReceived extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'payment.received';
    }
}
