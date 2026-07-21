<?php

namespace App\Modules\Diaspora\Services;

use App\Modules\Diaspora\Models\OwnerReport;

/**
 * Renders an Owner Report verdict-first (SYNTHESIS 2.4) and projects the USD
 * toggle using the FX rate immutably stamped on the report at issue time, so a
 * report opened months later shows the same USD it showed the day it was
 * written. Projection is display-only: usd = (kobo / 100) / rate. Stored money
 * stays kobo (PLAYBOOK 1 currency rule; USD only in this module).
 */
class OwnerReportPresenter
{
    /** @return array<string,mixed> */
    public function detail(OwnerReport $report, string $currency = 'ngn'): array
    {
        $usd = strtolower($currency) === 'usd';
        $fx = $report->fx ?? [];
        $rate = (float) ($fx['rate'] ?? 0);

        $base = [
            'id' => $report->id,
            'unit_id' => $report->unit_id,
            'period' => $report->period,
            'issued_at' => $report->issued_at?->toIso8601String(),
            'verdict' => ['state' => $report->verdict_state, 'line' => $report->verdict_line],
            'kpi_strip' => $this->projectKpis($report->kpi_strip ?? [], $usd, $rate),
            'narrative' => $report->narrative,
            'needs_attention' => $report->needs_attention ?? [],
            'evidence' => $report->evidence ?? [],
            'fx' => $fx,
            'generated_by' => $report->generated_by,
            'label' => $report->label,
            'delivery' => $report->delivery ?? ['in_app' => true, 'email' => true, 'parity' => 'identical'],
        ];

        if ($usd) {
            $base['currency'] = 'USD';
            $base['note'] = 'USD figures use the rate stamped when this report was issued.';
        }

        return $base;
    }

    /** @return array<string,mixed> */
    public function summary(OwnerReport $report): array
    {
        return [
            'id' => $report->id,
            'unit_id' => $report->unit_id,
            'period' => $report->period,
            'verdict' => $report->verdict_state,
            'headline' => $report->headline,
            'issued_at' => $report->issued_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<int,array<string,mixed>>  $kpis
     * @return array<int,array<string,mixed>>
     */
    private function projectKpis(array $kpis, bool $usd, float $rate): array
    {
        return array_map(function (array $kpi) use ($usd, $rate) {
            if ($usd && isset($kpi['value_kobo']) && $rate > 0) {
                $kpi['value_usd'] = number_format(((int) $kpi['value_kobo'] / 100) / $rate, 2, '.', '');
            }

            return $kpi;
        }, $kpis);
    }
}
