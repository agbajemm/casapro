<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "invoice.overdue" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class InvoiceOverdue extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'invoice.overdue';
    }
}
