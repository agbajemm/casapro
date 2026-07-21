<?php

namespace App\Modules\Deposits\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "deposit.deduction_added" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class DepositDeductionAdded extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'deposit.deduction_added';
    }
}
