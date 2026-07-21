<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "asset.service_due" -> auto-ticket to facility (ops.md Section 4). */
class AssetServiceDue extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'asset.service_due';
    }
}
