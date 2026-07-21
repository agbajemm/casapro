<?php

namespace App\Modules\Ops\Services;

use App\Modules\AI\Contracts\ManagerData;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Ops\Models\ShiftAttendance;
use App\Modules\Ops\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Real ManagerData seam over B4's operational data plus a best-effort read of the
 * sibling money (B2) and access (B3) surfaces, for B6's Manager Copilot read-only
 * tools (SECURITY.md 12: tool results are lean DTOs, tenant-scoped to $estateId,
 * carry no third-party PII). Every source is guarded so a missing sibling model
 * degrades that one metric to an empty shape rather than breaking the copilot.
 */
class ManagerDataAdapter implements ManagerData
{
    /** @return array<string,mixed> */
    public function arrears(int $estateId, array $params = []): array
    {
        return $this->guard(function () use ($estateId) {
            $model = 'App\\Modules\\Billing\\Models\\Invoice';
            if (! class_exists($model)) {
                return ['available' => false, 'units_in_arrears' => 0, 'total_kobo' => 0];
            }

            $rows = $model::query()->where('estate_id', $estateId)->where('balance', '>', 0)->get();

            return [
                'available' => true,
                'units_in_arrears' => (int) $rows->pluck('unit_id')->unique()->count(),
                'total_kobo' => (int) $rows->sum('balance'),
            ];
        });
    }

    /** @return array<string,mixed> */
    public function ticketStats(int $estateId, array $params = []): array
    {
        return $this->guard(function () use ($estateId) {
            $byStatus = Ticket::query()
                ->where('estate_id', $estateId)
                ->select('status', DB::raw('count(*) as c'))
                ->groupBy('status')
                ->pluck('c', 'status');

            return [
                'available' => true,
                'open' => (int) ($byStatus['open'] ?? 0),
                'in_progress' => (int) ($byStatus['in_progress'] ?? 0),
                'resolved' => (int) ($byStatus['resolved'] ?? 0),
                'closed' => (int) ($byStatus['closed'] ?? 0),
                'total' => (int) $byStatus->sum(),
            ];
        });
    }

    /** @return array<string,mixed> */
    public function gateActivity(int $estateId, array $params = []): array
    {
        return $this->guard(function () use ($estateId) {
            $model = 'App\\Modules\\Access\\Models\\GateLog';
            if (! class_exists($model)) {
                return ['available' => false, 'last_24h' => 0];
            }

            return [
                'available' => true,
                'last_24h' => (int) $model::query()
                    ->where('estate_id', $estateId)
                    ->where('created_at', '>=', now()->subDay())
                    ->count(),
            ];
        });
    }

    /** @return array<string,mixed> */
    public function occupancySummary(int $estateId, array $params = []): array
    {
        return $this->guard(function () use ($estateId) {
            $model = 'App\\Modules\\Identity\\Models\\UnitOccupancy';
            if (! class_exists($model)) {
                return ['available' => false, 'active_occupancies' => 0];
            }

            return [
                'available' => true,
                'active_occupancies' => (int) $model::query()
                    ->where('estate_id', $estateId)
                    ->where('status', 'active')
                    ->count(),
            ];
        });
    }

    /** @return array<string,mixed> */
    public function amenityUsage(int $estateId, array $params = []): array
    {
        return $this->guard(function () use ($estateId) {
            $rows = Reservation::query()
                ->where('estate_id', $estateId)
                ->select('status', DB::raw('count(*) as c'))
                ->groupBy('status')
                ->pluck('c', 'status');

            return [
                'available' => true,
                'confirmed' => (int) ($rows['confirmed'] ?? 0),
                'checked_in' => (int) ($rows['checked_in'] ?? 0),
                'cancelled' => (int) ($rows['cancelled'] ?? 0),
                'total' => (int) $rows->sum(),
            ];
        });
    }

    /** @return array<string,mixed> */
    public function staffAttendance(int $estateId, array $params = []): array
    {
        return $this->guard(function () use ($estateId) {
            $today = ShiftAttendance::query()
                ->where('estate_id', $estateId)
                ->whereDate('recorded_at', now()->toDateString());

            return [
                'available' => true,
                'clock_ins_today' => (int) (clone $today)->where('direction', 'in')->count(),
                'clock_outs_today' => (int) (clone $today)->where('direction', 'out')->count(),
            ];
        });
    }

    /**
     * @param  callable():array<string,mixed>  $fn
     * @return array<string,mixed>
     */
    private function guard(callable $fn): array
    {
        try {
            return $fn();
        } catch (Throwable) {
            return ['available' => false];
        }
    }
}
