<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\ManagerData;

/** Stub until the manager read seams land (filed in REQUESTS.md). Lean DTOs. */
class ManagerDataStub implements ManagerData
{
    public function arrears(int $estateId, array $params = []): array
    {
        return ['rows' => [], 'total_kobo' => 0, 'note' => 'Billing data source not yet wired.'];
    }

    public function ticketStats(int $estateId, array $params = []): array
    {
        return ['open' => 0, 'closed' => 0, 'by_category' => []];
    }

    public function gateActivity(int $estateId, array $params = []): array
    {
        return ['entries' => [], 'anomalies' => []];
    }

    public function occupancySummary(int $estateId, array $params = []): array
    {
        return ['units' => 0, 'occupied' => 0, 'vacant' => 0];
    }

    public function amenityUsage(int $estateId, array $params = []): array
    {
        return ['by_amenity' => []];
    }

    public function staffAttendance(int $estateId, array $params = []): array
    {
        return ['present' => 0, 'absent' => 0, 'roster' => []];
    }
}
