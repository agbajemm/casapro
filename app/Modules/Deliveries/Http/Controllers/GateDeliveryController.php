<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\UploadService;
use App\Modules\Deliveries\Http\Requests\CustodyRequest;
use App\Modules\Deliveries\Http\Requests\HandoverRequest;
use App\Modules\Deliveries\Http\Requests\WalkUpDeliveryRequest;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Policies\GateDeliveryPolicy;
use App\Modules\Deliveries\Seams\BadgeHandoverVerifier;
use App\Modules\Deliveries\Seams\ParcelSnapExtractor;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Deliveries\Services\DeliverySettingService;
use App\Modules\Deliveries\Support\DeliveryPresenter;
use App\Modules\Identity\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Gate Station delivery panel (deliveries.md 2.2). Security role. The board and unit
 * picker carry unit labels and delivery state only, never resident PII or
 * courier_phone (non-enumeration, SECURITY.md 17.5). Every state transition is
 * IDEMPOTENT; handover runs the M3 badge check and audits every denial. No endpoint
 * opens a barrier: arrival pings the resident, entry stays a resident decision.
 */
class GateDeliveryController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, GateDeliveryPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Delivery::query()->with('unit')->where('status', '!=', 'collected');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($request->boolean('priority')) {
            $query->where('perishable', true);
        }

        // Delta polling: ascending window after the last seen id.
        if ($afterId = $request->query('after_id')) {
            $rows = $query->where('id', '>', (int) $afterId)->orderBy('id')->limit(100)->get();

            return $this->data(
                $rows->map(fn (Delivery $d) => DeliveryPresenter::gateRow($d))->values(),
                meta: ['last_id' => $rows->last()?->id],
            );
        }

        // Perishable/food sorts to the top so it is never left to spoil (C4).
        $page = $query->orderByDesc('perishable')->orderByDesc('id')
            ->cursorPaginate(min(100, (int) $request->integer('per_page', 25)));

        return $this->paginated($page, fn (Delivery $d) => DeliveryPresenter::gateRow($d));
    }

    /**
     * Walk-up unit picker. Returns {id, label} ONLY for the security role: never
     * resident names, phones, occupancy, or vehicle data (non-enumeration invariant).
     */
    public function units(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, GateDeliveryPolicy::class, 'searchUnits')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Unit::query()->orderBy('label')->limit(25);
        if ($search = $request->query('search')) {
            $query->where('label', 'like', '%'.$search.'%');
        }

        $units = $query->get()->map(fn (Unit $u) => ['id' => $u->id, 'label' => $u->label]);

        return $this->data($units);
    }

    public function walkUp(WalkUpDeliveryRequest $request, DeliveryService $service, ParcelSnapExtractor $snap, UploadService $uploads): JsonResponse
    {
        if (! $this->policyAllows($request, GateDeliveryPolicy::class, 'logWalkUp')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();
        $guard = $request->user();

        // Parcel Snap: assistive-only. It never blocks the log; a failed pipeline or
        // no key degrades to manual/ai_disabled (SECURITY.md 17.6, checklist 15-16).
        $parcelSnap = null;
        if (! empty($data['parcel_snap_upload_token'])) {
            $binary = '';
            try {
                $uploads->consume($guard, $data['parcel_snap_upload_token'], 'delivery_parcel');
            } catch (ValidationException) {
                // Scope not yet registered by Core (REQUESTS filed) or invalid token:
                // degrade, never block the guard.
            }
            $parcelSnap = $snap->extract($estateId, $binary);
        }

        $delivery = $service->logWalkUp($guard, $estateId, $data, $parcelSnap);

        return $this->data(
            DeliveryPresenter::gateWalkUp($delivery, ['id' => $guard->id, 'name' => $guard->name]),
            status: 201,
        );
    }

    public function arrive(Request $request, int $delivery, DeliveryService $service): JsonResponse
    {
        if (! $this->policyAllows($request, GateDeliveryPolicy::class, 'arrive')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model = $this->findActive($delivery);
        if (! $model) {
            return $this->error('not_found', 'Delivery not found.', [], 404);
        }

        $service->arrive($request->user(), $model);

        return $this->data(DeliveryPresenter::gateRow($model->refresh()->load('unit')), meta: ['idempotent_replay' => false]);
    }

    public function custody(CustodyRequest $request, int $delivery, DeliveryService $service): JsonResponse
    {
        if (! $this->policyAllows($request, GateDeliveryPolicy::class, 'custody')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model = $this->findActive($delivery);
        if (! $model) {
            return $this->error('not_found', 'Delivery not found.', [], 404);
        }

        $service->custody($request->user(), $model, $request->validated()['custody_location']);

        return $this->data(DeliveryPresenter::gateRow($model->refresh()->load('unit')), meta: ['idempotent_replay' => false]);
    }

    public function handover(HandoverRequest $request, int $delivery, DeliveryService $service, BadgeHandoverVerifier $verifier, DeliverySettingService $settings, AuditWriter $audit, UploadService $uploads): JsonResponse
    {
        if (! $this->policyAllows($request, GateDeliveryPolicy::class, 'handover')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model = $this->findActive($delivery);
        if (! $model) {
            return $this->error('not_found', 'Delivery not found.', [], 404);
        }

        $data = $request->validated();
        $estateId = $model->estate_id;
        $receivingOccupancyId = (int) $data['receiving_occupancy_id'];

        // The M3 badge check: HMAC-verify, ACTIVE, belongs to the occupancy, and that
        // occupancy is an active registered occupant of the delivery's unit.
        $result = $verifier->verify($estateId, $data['badge_token'], $receivingOccupancyId, (int) $model->unit_id);

        // When the delivery resolved to hand_to_staff [named], the receiver must match
        // the named occupant (or a resident-set auto-release-to-staff policy).
        $namedOk = $this->namedReceiverAllowed($model, $receivingOccupancyId, $settings);

        if (! $result['ok'] || ! $namedOk) {
            $audit->write(
                action: 'delivery.handover_denied',
                estateId: $estateId,
                actorId: $request->user()->id,
                subjectType: 'delivery',
                subjectId: $model->id,
                payload: [
                    'receiving_occupancy_id' => $receivingOccupancyId,
                    'reason' => $result['ok'] ? 'named_mismatch' : $result['reason'],
                ],
            );

            return $this->error('forbidden', 'This receiver cannot take custody of this delivery.', [], 403);
        }

        $proofPath = null;
        if (! empty($data['proof_upload_token'])) {
            try {
                $row = $uploads->consume($request->user(), $data['proof_upload_token'], 'gate');
                $proofPath = 'estates/'.$estateId.'/delivery_proof/'.$row->id.'.jpg';
            } catch (ValidationException) {
                // Proof is optional; a bad token never blocks a valid handover.
            }
        }

        $completed = $service->completeHandover($request->user(), $model, $receivingOccupancyId, $result['user_id'], $proofPath);

        return $this->data(DeliveryPresenter::handover($completed->load('receivedBy')), meta: ['idempotent_replay' => false]);
    }

    /**
     * hand_to_staff [named]: the receiver must be the named occupant, or listed in the
     * estate's resident-set auto_release_to_staff policy. Any other resolution places
     * no named constraint (the badge check already bounds it to a unit occupant).
     */
    private function namedReceiverAllowed(Delivery $delivery, int $receivingOccupancyId, DeliverySettingService $settings): bool
    {
        if ($delivery->resolution !== 'hand_to_staff' || ! $delivery->named_occupancy_id) {
            return true;
        }

        if ($receivingOccupancyId === (int) $delivery->named_occupancy_id) {
            return true;
        }

        $policy = $settings->resolve($delivery->estate_id)->auto_release_to_staff ?? [];
        $enabled = (bool) ($policy['enabled'] ?? false);
        $ids = $policy['occupancy_ids'] ?? [];

        return $enabled && in_array($receivingOccupancyId, $ids, true);
    }

    private function findActive(int $delivery): ?Delivery
    {
        return Delivery::query()->with('unit')->find($delivery);
    }
}
