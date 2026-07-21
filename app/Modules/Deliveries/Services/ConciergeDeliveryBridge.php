<?php

namespace App\Modules\Deliveries\Services;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Seams\Concierge\DeliveriesQuery;
use App\Modules\Deliveries\Seams\Concierge\DeliveryActions;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * B10's implementation of the concierge read + action seams (deliveries.md C4). Kept
 * tenant- and user-scoped and lean: the query returns only open deliveries on the
 * user's own active units, the action only sets the user's own hold preference and
 * never grants entry. B6 binds its concierge tools to the DeliveriesQuery /
 * DeliveryActions interfaces this class satisfies.
 */
class ConciergeDeliveryBridge implements DeliveriesQuery, DeliveryActions
{
    public function __construct(private DeliveryService $deliveries) {}

    public function openForUser(int $estateId, int $userId): array
    {
        $unitIds = $this->unitIds($estateId, $userId);
        if (! $unitIds) {
            return [];
        }

        return Delivery::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->whereIn('unit_id', $unitIds)
            ->where('status', '!=', 'collected')
            ->with('unit')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (Delivery $d) => [
                'id' => (int) $d->id,
                'status' => $d->status,
                'vendor' => $d->vendor,
                'unit_label' => $d->unit?->label,
                'perishable' => (bool) $d->perishable,
            ])
            ->all();
    }

    public function holdNext(int $estateId, int $userId, ?int $deliveryId = null): array
    {
        $unitIds = $this->unitIds($estateId, $userId);
        if (! $unitIds) {
            return ['held' => false, 'delivery_id' => null];
        }

        $query = Delivery::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->whereIn('unit_id', $unitIds)
            ->whereIn('status', ['expected', 'arrived']);

        $delivery = $deliveryId
            ? (clone $query)->where('id', $deliveryId)->first()
            : $query->orderBy('id')->first();

        if (! $delivery) {
            return ['held' => false, 'delivery_id' => null];
        }

        $user = User::find($userId);
        $this->deliveries->hold($user, $delivery, 'leave_at_gate');

        return ['held' => true, 'delivery_id' => (int) $delivery->id];
    }

    /** @return array<int,int> */
    private function unitIds(int $estateId, int $userId): array
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->pluck('unit_id')
            ->all();
    }
}
