<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "vendor.document_expiring" -> manager alert at 30/7/1 (ops.md). */
class VendorDocumentExpiring extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'vendor.document_expiring';
    }
}
