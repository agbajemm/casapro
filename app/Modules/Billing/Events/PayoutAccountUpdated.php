<?php

namespace App\Modules\Billing\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "payout_account.updated" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class PayoutAccountUpdated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'payout_account.updated';
    }
}
