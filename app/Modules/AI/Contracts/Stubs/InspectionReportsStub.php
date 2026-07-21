<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\InspectionReports;

/** Stub until B5 inspection reports land (filed in REQUESTS.md). */
class InspectionReportsStub implements InspectionReports
{
    public function storeComparison(int $estateId, array $report): array
    {
        return ['status' => 'draft', 'accepted' => false];
    }
}
