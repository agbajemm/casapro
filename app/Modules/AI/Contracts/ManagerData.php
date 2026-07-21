<?php

namespace App\Modules\AI\Contracts;

/**
 * Seam over the estate's own operational data for the Manager Copilot read-only
 * tools (query_arrears, ticket_stats, gate_activity, occupancy_summary,
 * amenity_usage, staff_attendance). Every method returns a lean DTO the model
 * renders as a native table; all reads are tenant-scoped to $estateId.
 */
interface ManagerData
{
    /** @return array<string,mixed> */
    public function arrears(int $estateId, array $params = []): array;

    /** @return array<string,mixed> */
    public function ticketStats(int $estateId, array $params = []): array;

    /** @return array<string,mixed> */
    public function gateActivity(int $estateId, array $params = []): array;

    /** @return array<string,mixed> */
    public function occupancySummary(int $estateId, array $params = []): array;

    /** @return array<string,mixed> */
    public function amenityUsage(int $estateId, array $params = []): array;

    /** @return array<string,mixed> */
    public function staffAttendance(int $estateId, array $params = []): array;
}
