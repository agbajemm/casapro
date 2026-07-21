<?php

namespace App\Modules\AI\Contracts;

/**
 * Vision consumer seam (PLAYBOOK 7A/7.6). B5 stores the Inspection Comparator
 * findings into inspection_reports, labeled AI-assisted, subject to manager
 * confirmation.
 */
interface InspectionReports
{
    /** @param array{move_in_ref:?string, move_out_ref:?string, findings:array} $report */
    public function storeComparison(int $estateId, array $report): array;
}
