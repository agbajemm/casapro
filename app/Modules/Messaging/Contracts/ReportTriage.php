<?php

namespace App\Modules\Messaging\Contracts;

/**
 * Degradable report-triage seam (ADDENDUM_A A2). B6 binds the real fast-tier
 * classifier, batched via BatchDispatcher; the default stub returns a pending
 * state so the moderation queue works with no API key.
 */
interface ReportTriage
{
    /**
     * @return array{status:string, category?:string, severity?:string}
     */
    public function classify(string $body, string $reason): array;
}
