<?php

namespace App\Modules\AI\Contracts;

/**
 * Seam over B2/B3 for the Anomaly Sentinel daily brief: duplicate invoices, vend
 * or diesel spikes, gate oddities, reconciliation mismatches. Lean signal DTOs
 * only; the model composes the brief.
 */
interface AnomalySignals
{
    /** @return array<string, array<int, array<string,mixed>>> */
    public function collect(int $estateId): array;
}
