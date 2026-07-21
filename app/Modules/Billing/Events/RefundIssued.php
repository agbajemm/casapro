<?php

namespace App\Modules\Billing\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "refund.issued" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class RefundIssued extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'refund.issued';
    }
}
