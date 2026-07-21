<?php

namespace App\Modules\Deposits\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "deposit.refunded" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class DepositRefunded extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'deposit.refunded';
    }
}
