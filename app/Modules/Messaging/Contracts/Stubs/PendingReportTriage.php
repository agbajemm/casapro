<?php

namespace App\Modules\Messaging\Contracts\Stubs;

use App\Modules\Messaging\Contracts\ReportTriage;

/**
 * Default binding until B6 lands the real triage classifier (REQUESTS.md).
 * Returns a human-review pending state; the queue never blocks on AI.
 */
class PendingReportTriage implements ReportTriage
{
    public function classify(string $body, string $reason): array
    {
        return ['status' => 'ai_disabled'];
    }
}
