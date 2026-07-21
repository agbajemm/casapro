<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\OwnerReports;

/** Stub until B5 owner reports land (filed in REQUESTS.md). */
class OwnerReportsStub implements OwnerReports
{
    public function storeReport(int $estateId, array $report): array
    {
        return ['status' => 'draft', 'accepted' => false];
    }
}
