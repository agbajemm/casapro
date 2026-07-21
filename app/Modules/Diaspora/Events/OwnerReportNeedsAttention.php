<?php

namespace App\Modules\Diaspora\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "owner.report_needs_attention" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class OwnerReportNeedsAttention extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'owner.report_needs_attention';
    }
}
