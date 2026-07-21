<?php

namespace App\Modules\Deposits\Services;

use App\Modules\AI\Contracts\InspectionReports;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Deposits\Events\InspectionReportReady;
use App\Modules\Deposits\Models\InspectionReport;

/**
 * B5's real implementation of the B6 InspectionReports seam (PLAYBOOK 7.6). The
 * Inspection Comparator writes its structured findings here; B5 owns the row and
 * always labels it assistive. The findings never auto-mutate the deposit ledger.
 * Bound over B6's stub in the B5 bootstrap.
 */
class InspectionReportsWriter implements InspectionReports
{
    public function __construct(private AutomationDispatcher $dispatcher) {}

    /**
     * @param  array{move_in_ref:?string, move_out_ref:?string, findings:array, inspection_id?:int, summary?:string, model?:string}  $report
     */
    public function storeComparison(int $estateId, array $report): array
    {
        $inspectionId = $report['inspection_id'] ?? ($report['move_out_ref'] ? (int) $report['move_out_ref'] : null);

        $row = InspectionReport::updateOrCreate(
            $inspectionId
                ? ['estate_id' => $estateId, 'inspection_id' => $inspectionId]
                : ['estate_id' => $estateId, 'id' => 0],
            [
                'move_out_inspection_id' => $inspectionId,
                'status' => 'ready',
                'model' => $report['model'] ?? null,
                'label' => 'AI-assisted assessment, subject to manager confirmation',
                'findings' => $report['findings'] ?? [],
                'summary' => $report['summary'] ?? null,
                'generated_by' => $report['model'] ?? 'ai',
                'generated_at' => now(),
            ],
        );

        $this->dispatcher->dispatch(new InspectionReportReady($estateId, [
            'report_id' => $row->id, 'inspection_id' => $inspectionId,
        ]));

        return ['report_id' => $row->id, 'status' => 'ready'];
    }
}
