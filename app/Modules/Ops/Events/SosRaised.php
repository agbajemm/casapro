<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "sos.raised" on the Automation bus (ops.md Section 4, shared with
 * access.md): alert tree, gate flash, security phones, incident log entry. Ops
 * fires this when an emergency ticket escalates; B3 fires it from the panic button.
 */
class SosRaised extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'sos.raised';
    }
}
