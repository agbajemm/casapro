<?php

namespace App\Modules\Billing\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "invoice.generated" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class InvoiceGenerated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'invoice.generated';
    }
}
