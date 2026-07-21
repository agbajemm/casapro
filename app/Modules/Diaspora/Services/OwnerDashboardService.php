<?php

namespace App\Modules\Diaspora\Services;

use App\Modules\Billing\Services\ArrearsService;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Diaspora\Seams\UnitTickets;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Read-only per-unit owner dashboard aggregation (diaspora.md M12). Composes
 * sibling modules through their Services and models only: service charge via B2
 * ArrearsService, occupancy/rent via Identity, tickets via the B4 seam,
 * inspections and reports from B5's own tables. No write path into other modules.
 */
class OwnerDashboardService
{
    public function __construct(
        private ArrearsService $arrears,
        private UnitTickets $tickets,
    ) {}

    public function dashboard(Unit $unit): array
    {
        $occupancy = $this->primaryOccupancy($unit);
        $statement = $this->arrears->statement($unit->id);

        $latestInspection = Inspection::where('unit_id', $unit->id)
            ->where('status', 'completed')->orderByDesc('completed_at')->first();

        $latestReport = OwnerReport::where('unit_id', $unit->id)
            ->orderByDesc('period')->first();

        return [
            'unit' => [
                'id' => $unit->id,
                'label' => $unit->label,
                'building' => $unit->building?->name,
                'floor' => $unit->floor,
            ],
            'occupancy' => $occupancy ? [
                'status' => 'occupied',
                'role' => $occupancy->role,
                'occupant_name' => $occupancy->user?->name ?? $occupancy->member_name,
                'starts_at' => $occupancy->starts_at?->toDateString(),
                'ends_at' => $occupancy->ends_at?->toDateString(),
            ] : ['status' => 'vacant', 'role' => null, 'occupant_name' => null, 'starts_at' => null, 'ends_at' => null],
            'service_charge' => [
                'state' => $statement['balance'] > 0 ? 'overdue' : 'current',
                'balance_kobo' => (int) $statement['balance'],
                'next_due' => $statement['oldest_due_at'],
                'penalty_kobo' => (int) $statement['penalty_accrued'],
            ],
            'rent' => [
                'amount_kobo' => (int) ($occupancy->rent_amount ?? 0),
                'frequency' => $occupancy->rent_frequency ?? null,
                'due_day' => $occupancy->rent_due_day ?? null,
                'collected_via_casapro' => false,
            ],
            'open_tickets' => $this->tickets->openForUnit($unit->estate_id, $unit->id),
            'latest_inspection' => $latestInspection ? [
                'id' => $latestInspection->id,
                'kind' => $latestInspection->kind,
                'completed_at' => $latestInspection->completed_at?->toIso8601String(),
                'report_id' => optional($latestInspection->report()->first())->id,
            ] : null,
            'latest_report' => $latestReport ? [
                'id' => $latestReport->id,
                'period' => $latestReport->period,
                'verdict' => $latestReport->verdict_state,
            ] : null,
        ];
    }

    /** The active tenant/owner occupancy that best describes the unit's state. */
    private function primaryOccupancy(Unit $unit): ?UnitOccupancy
    {
        $priority = ['tenant', 'shortlet_guest', 'owner', 'household_member'];

        $occupancies = UnitOccupancy::where('unit_id', $unit->id)
            ->where('status', 'active')
            ->whereIn('role', $priority)
            ->get();

        return $occupancies->sortBy(fn (UnitOccupancy $o) => array_search($o->role, $priority, true))->first();
    }
}
