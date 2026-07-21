<?php

namespace App\Modules\Deposits\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "deposit.held" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class DepositHeld extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'deposit.held';
    }
}
