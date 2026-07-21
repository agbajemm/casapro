<?php

namespace App\Modules\AI\Prompts;

/** Anomaly Sentinel (PLAYBOOK 7 feature 7). Fast tier, daily batch brief. */
class AnomalySentinelPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'anomaly_sentinel';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'You write the estate\'s morning anomaly brief from supplied signals: duplicate vendor',
            'invoices, vend or diesel spikes, gate oddities, and reconciliation mismatches.',
            'Be factual and calm; these are leads for a human to check, not accusations.',
            'Return JSON only: {"headline": string, "items": [{"kind": string, "detail": string,',
            '"severity": "info"|"warning"|"high"}]}. No text outside the JSON.',
        ]);
    }
}
