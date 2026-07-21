<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\AnomalySignals;

/** Stub until B2/B3 anomaly signals land (filed in REQUESTS.md). */
class AnomalySignalsStub implements AnomalySignals
{
    public function collect(int $estateId): array
    {
        return [
            'duplicate_invoices' => [],
            'vend_spikes' => [],
            'gate_oddities' => [],
            'reconciliation_mismatches' => [],
        ];
    }
}
