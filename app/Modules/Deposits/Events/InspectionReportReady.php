<?php

namespace App\Modules\Deposits\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "inspection.report_ready" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class InspectionReportReady extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'inspection.report_ready';
    }
}
