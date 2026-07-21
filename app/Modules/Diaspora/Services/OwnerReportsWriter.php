<?php

namespace App\Modules\Diaspora\Services;

use App\Modules\AI\Contracts\OwnerReports;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Diaspora\Events\OwnerReportIssued;
use App\Modules\Diaspora\Events\OwnerReportNeedsAttention;
use App\Modules\Diaspora\Models\OwnerReport;

/**
 * B5's real implementation of the B6 OwnerReports seam (PLAYBOOK 7 feature 9).
 * The Owner Report writer produces the verdict-first content; B5 owns the row,
 * the render surfaces, and the rate-stamped USD toggle. With no AI key the
 * scheduled job emits a system fallback (generated_by "system"), structure and
 * delivery unchanged so the UI does not branch. Bound over B6's stub.
 */
class OwnerReportsWriter implements OwnerReports
{
    public function __construct(private AutomationDispatcher $dispatcher) {}

    /**
     * @param  array{owner_user_id:int, period:string, body:string, figures:array}  $report
     */
    public function storeReport(int $estateId, array $report): array
    {
        $figures = $report['figures'] ?? [];
        $needsAttention = $figures['needs_attention'] ?? [];

        $row = OwnerReport::updateOrCreate(
            [
                'estate_id' => $estateId,
                'unit_id' => (int) ($figures['unit_id'] ?? 0),
                'period' => $report['period'],
            ],
            [
                'owner_user_id' => $report['owner_user_id'],
                'verdict_state' => $figures['verdict']['state'] ?? 'green',
                'headline' => $figures['headline'] ?? 'Monthly report',
                'verdict_line' => $figures['verdict']['line'] ?? ($report['body'] ? substr($report['body'], 0, 180) : 'Report issued.'),
                'kpi_strip' => $figures['kpi_strip'] ?? [],
                'narrative' => $report['body'] ?? null,
                'needs_attention' => $needsAttention,
                'evidence' => $figures['evidence'] ?? [],
                'fx' => $figures['fx'] ?? null,
                'generated_by' => $figures['generated_by'] ?? ($report['generated_by'] ?? 'ai'),
                'label' => $figures['label'] ?? 'AI-written report',
                'delivery' => ['in_app' => true, 'email' => true, 'parity' => 'identical'],
                'issued_at' => now(),
            ],
        );

        $this->dispatcher->dispatch(new OwnerReportIssued($estateId, [
            'report_id' => $row->id, 'unit_id' => $row->unit_id, 'period' => $row->period,
        ]));

        if (! empty($needsAttention)) {
            $this->dispatcher->dispatch(new OwnerReportNeedsAttention($estateId, [
                'report_id' => $row->id, 'unit_id' => $row->unit_id, 'items' => count($needsAttention),
            ]));
        }

        return ['report_id' => $row->id, 'period' => $row->period];
    }
}
