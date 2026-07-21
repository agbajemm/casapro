<?php

namespace App\Modules\AI\Contracts;

/**
 * Vision/report consumer seam (PLAYBOOK 7 feature 9). B5 stores the monthly Owner
 * Report into owner_reports.
 */
interface OwnerReports
{
    /** @param array{owner_user_id:int, period:string, body:string, figures:array} $report */
    public function storeReport(int $estateId, array $report): array;
}
