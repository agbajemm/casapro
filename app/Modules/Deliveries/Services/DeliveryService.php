<?php

namespace App\Modules\Deliveries\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Deliveries\Events\DeliveryArrived;
use App\Modules\Deliveries\Events\DeliveryCollected;
use App\Modules\Deliveries\Events\DeliveryInCustody;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryEvent;
use App\Modules\Deliveries\Seams\DeliveryCodeMinter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The delivery lifecycle engine (deliveries.md, C2). Owns the state machine
 * (expected -> arrived -> in_custody -> out_for_handover -> collected), the immutable
 * delivery_events trail, the automation events, and the resident notifications.
 *
 * Every state transition is IDEMPOTENT under a row lock with a status-advance guard:
 * a replay (or an out-of-order double-tap) is a no-op that returns the current state
 * and never re-fires a notification or writes a duplicate event (SECURITY.md 17.7).
 * Entry is never automatic here: no method opens a barrier (SECURITY.md 17.2).
 */
class DeliveryService
{
    public function __construct(
        private DeliveryCodeMinter $minter,
        private DeliveryNotifier $notifier,
        private AuditWriter $audit,
        private AutomationDispatcher $automation,
    ) {}

    /**
     * Resident expects a delivery: mint a short-window purpose:delivery code through
     * the M2 engine and open the record at "expected". The plaintext code/QR are
     * stashed on the model for the single mint response only.
     *
     * @param  array<string,mixed>  $data
     */
    public function expect(User $resident, int $estateId, array $data): Delivery
    {
        $windowStart = now()->subMinutes(30)->toIso8601String();
        $windowEnd = isset($data['expected_to'])
            ? Carbon::parse($data['expected_to'])->addMinutes(30)->toIso8601String()
            : now()->addHours(3)->toIso8601String();

        $maxUses = ! empty($data['saved_vendor_id']) ? 5 : 1;

        $minted = $this->minter->mintDeliveryCode($estateId, (int) $data['unit_id'], $windowStart, $windowEnd, $maxUses);

        $delivery = Delivery::create([
            'estate_id' => $estateId,
            'unit_id' => $data['unit_id'],
            'expected_by_user_id' => $resident->id,
            'access_code_id' => $minted['id'],
            'saved_vendor_id' => $data['saved_vendor_id'] ?? null,
            'kind' => 'expected',
            'status' => 'expected',
            'vendor' => $data['vendor'] ?? null,
            'description' => $data['description'] ?? null,
            'courier_phone' => $data['courier_phone'] ?? null,
            'perishable' => $data['perishable'] ?? false,
            'drop_preference' => $data['drop_preference'] ?? 'call_me',
            'named_occupancy_id' => $data['named_occupancy_id'] ?? null,
            'expected_from' => $data['expected_from'] ?? null,
            'expected_to' => $data['expected_to'] ?? null,
        ]);

        $this->recordEvent($delivery, 'expected', $resident->id, ['vendor' => $delivery->vendor]);

        // Carry the mint secrets for the response only (never persisted on delivery).
        $delivery->setAttribute('minted_code', $minted);

        return $delivery;
    }

    /**
     * Guard logs a walk-up (no code). Opens at "arrived" and pings the unit. Entry is
     * never automatic: the ping asks the resident to approve or hold.
     *
     * @param  array<string,mixed>  $data
     * @param  array{status:string, vendor:?string, tracking:?string, confidence:?float}|null  $parcelSnap
     */
    public function logWalkUp(User $guard, int $estateId, array $data, ?array $parcelSnap = null): Delivery
    {
        $delivery = Delivery::create([
            'estate_id' => $estateId,
            'unit_id' => $data['unit_id'],
            'logged_by_user_id' => $guard->id,
            'kind' => 'walkup',
            'status' => 'arrived',
            'vendor' => $data['vendor'] ?? ($parcelSnap['vendor'] ?? null),
            'description' => $data['description'] ?? null,
            'courier_name' => $data['courier_name'] ?? null,
            'courier_phone' => $data['courier_phone'] ?? null,
            'perishable' => $data['perishable'] ?? false,
            'parcel_snap' => $parcelSnap,
            'arrived_at' => now(),
        ]);

        $this->recordEvent($delivery, 'arrived', $guard->id, ['kind' => 'walkup']);
        $this->fireArrived($delivery);

        return $delivery;
    }

    /** Code-matched arrival in one tap. IDEMPOTENT advance to "arrived". */
    public function arrive(User $guard, Delivery $delivery): Delivery
    {
        return $this->advance($delivery, 'arrived', function (Delivery $d) use ($guard) {
            $d->arrived_at = now();
            $d->save();
            $this->recordEvent($d, 'arrived', $guard->id, ['kind' => 'expected']);
            $this->fireArrived($d);
        });
    }

    /** Record custody (shelf/pigeonhole label). IDEMPOTENT advance to "in_custody". */
    public function custody(User $guard, Delivery $delivery, string $location): Delivery
    {
        return $this->advance($delivery, 'in_custody', function (Delivery $d) use ($guard, $location) {
            $d->custody_location = $location;
            $d->custody_at = now();
            $d->hold_requested = false;
            $d->save();
            $this->recordEvent($d, 'in_custody', $guard->id, ['custody_location' => $location]);

            $this->notifier->inCustody($d);
            $this->automation->dispatch(new DeliveryInCustody($d->estate_id, [
                'delivery_id' => $d->id, 'unit_id' => $d->unit_id, 'custody_location' => $location,
            ]));
        });
    }

    /**
     * Complete a badge-verified handover (the badge check ran in the controller).
     * IDEMPOTENT: a replayed key never hands the parcel over twice. Writes the
     * delivery.collected audit row (receiver occupancy recorded) and fires the event.
     */
    public function completeHandover(User $guard, Delivery $delivery, int $receivingOccupancyId, ?int $receiverUserId, ?string $proofPath): Delivery
    {
        return DB::transaction(function () use ($guard, $delivery, $receivingOccupancyId, $receiverUserId, $proofPath) {
            $fresh = Delivery::withoutEstateScope()->lockForUpdate()->find($delivery->id);

            if ($fresh->isCollected()) {
                return $fresh; // idempotent no-op: never a second handover
            }

            $fresh->status = 'collected';
            $fresh->received_occupancy_id = $receivingOccupancyId;
            $fresh->received_by_user_id = $receiverUserId;
            $fresh->proof_photo_path = $proofPath;
            $fresh->out_for_handover_at ??= now();
            $fresh->collected_at = now();
            $fresh->save();

            $this->recordEvent($fresh, 'collected', $guard->id, [
                'received_occupancy_id' => $receivingOccupancyId,
            ]);

            $this->audit->write(
                action: 'delivery.collected',
                estateId: $fresh->estate_id,
                actorId: $guard->id,
                subjectType: 'delivery',
                subjectId: $fresh->id,
                payload: ['received_occupancy_id' => $receivingOccupancyId, 'unit_id' => $fresh->unit_id],
            );

            $this->notifier->collected($fresh);
            $this->automation->dispatch(new DeliveryCollected($fresh->estate_id, [
                'delivery_id' => $fresh->id, 'unit_id' => $fresh->unit_id,
                'received_occupancy_id' => $receivingOccupancyId,
            ]));

            return $fresh;
        });
    }

    /** Resident asks the gate to hold the parcel at the gate for later collection. */
    public function hold(User $resident, Delivery $delivery, ?string $preference): Delivery
    {
        $delivery->hold_requested = true;
        if ($preference) {
            $delivery->drop_preference = $preference;
        }
        $delivery->save();

        $this->recordEvent($delivery, 'held', $resident->id, ['drop_preference' => $delivery->drop_preference]);

        return $delivery;
    }

    /**
     * Resident authorizes release. The drop resolution (let_up / hold_at_gate /
     * hand_to_staff) is recorded; a hand_to_staff resolution binds the named
     * occupancy (already validated as an active occupant by the FormRequest) and is
     * audited. This authorizes handover but does not complete it: the actual handover
     * still runs the M3 badge check.
     */
    public function release(User $resident, Delivery $delivery, string $resolution, ?int $namedOccupancyId): Delivery
    {
        $delivery->resolution = $resolution;
        $delivery->hold_requested = $resolution === 'hold_at_gate';

        if ($resolution === 'hand_to_staff') {
            $delivery->drop_preference = 'hand_to_staff';
            $delivery->named_occupancy_id = $namedOccupancyId;
        }
        $delivery->save();

        $this->recordEvent($delivery, 'released', $resident->id, [
            'resolution' => $resolution,
            'named_occupancy_id' => $namedOccupancyId,
        ]);

        if ($resolution === 'hand_to_staff') {
            // Authorizing release to a named occupant is a sensitive write (audited).
            $this->audit->write(
                action: 'delivery.release_authorized',
                estateId: $delivery->estate_id,
                actorId: $resident->id,
                subjectType: 'delivery',
                subjectId: $delivery->id,
                payload: ['resolution' => $resolution, 'named_occupancy_id' => $namedOccupancyId],
            );
        }

        return $delivery;
    }

    /**
     * Shared idempotent status-advance guard. Locks the row, and only runs the
     * transition when the delivery has not already reached the target status.
     */
    private function advance(Delivery $delivery, string $target, callable $apply): Delivery
    {
        return DB::transaction(function () use ($delivery, $target, $apply) {
            $fresh = Delivery::withoutEstateScope()->lockForUpdate()->find($delivery->id);

            if ($fresh->isAtLeast($target)) {
                return $fresh; // idempotent no-op
            }

            $fresh->status = $target;
            $apply($fresh);

            return $fresh->refresh();
        });
    }

    private function fireArrived(Delivery $delivery): void
    {
        $this->notifier->arrived($delivery);
        $this->automation->dispatch(new DeliveryArrived($delivery->estate_id, [
            'delivery_id' => $delivery->id,
            'unit_id' => $delivery->unit_id,
            'kind' => $delivery->kind,
            'perishable' => (bool) $delivery->perishable,
        ]));
    }

    private function recordEvent(Delivery $delivery, string $type, ?int $actorId, array $meta = []): DeliveryEvent
    {
        return DeliveryEvent::create([
            'estate_id' => $delivery->estate_id,
            'delivery_id' => $delivery->id,
            'type' => $type,
            'actor_user_id' => $actorId,
            'meta' => $meta ?: null,
        ]);
    }
}
