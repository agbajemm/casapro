<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Deliveries\Http\Requests\HoldDeliveryRequest;
use App\Modules\Deliveries\Http\Requests\ReleaseDeliveryRequest;
use App\Modules\Deliveries\Http\Requests\StoreDeliveryRequest;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Policies\DeliveryPolicy;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Deliveries\Support\DeliveryPresenter;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Resident deliveries (deliveries.md 2.1). Object-level ownership throughout: a
 * resident sees, holds, and releases only their own unit's deliveries. Expecting a
 * delivery mints a purpose:delivery M2 code (IDEMPOTENT via EnsureIdempotency on the
 * route). Entry is never automatic: hold/release set intent, never open a barrier.
 */
class DeliveryController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, DeliveryPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $user = $request->user();
        $query = Delivery::query()->orderByDesc('id');

        if (! Access::manages($user)) {
            $unitIds = Access::occupiedUnitIds($user);
            $query->where(function ($q) use ($user, $unitIds) {
                $q->where('expected_by_user_id', $user->id);
                if ($unitIds) {
                    $q->orWhereIn('unit_id', $unitIds);
                }
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($kind = $request->query('kind')) {
            $query->where('kind', $kind);
        }

        return $this->paginated(
            $query->with('unit')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Delivery $d) => DeliveryPresenter::residentRow($d),
        );
    }

    public function show(Request $request, int $delivery): JsonResponse
    {
        $model = Delivery::with(['unit', 'events', 'receivedBy'])->find($delivery);
        if (! $model) {
            return $this->error('not_found', 'Delivery not found.', [], 404);
        }
        if (! $this->policyAllows($request, DeliveryPolicy::class, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data(DeliveryPresenter::residentDetail($model));
    }

    public function store(StoreDeliveryRequest $request, DeliveryService $service): JsonResponse
    {
        if (! $this->policyAllows($request, DeliveryPolicy::class, 'create')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        // Normalize the expected_window shape into the columns.
        if (isset($data['expected_window'])) {
            $data['expected_from'] = $data['expected_window']['from'] ?? null;
            $data['expected_to'] = $data['expected_window']['to'] ?? null;
        }

        // hand_to_staff must name an active registered occupant of the unit.
        if (($data['drop_preference'] ?? null) === 'hand_to_staff') {
            if (! $this->isRegisteredOccupant($estateId, (int) $data['unit_id'], (int) $data['named_occupancy_id'])) {
                return $this->error('validation_failed', 'That occupant is not registered on this unit.',
                    ['named_occupancy_id' => 'not_a_registered_occupant'], 422);
            }
        }

        $delivery = $service->expect($request->user(), $estateId, $data);

        return $this->data($this->presentCreated($delivery), meta: ['idempotent_replay' => false], status: 201);
    }

    public function hold(HoldDeliveryRequest $request, int $delivery, DeliveryService $service): JsonResponse
    {
        $model = Delivery::with('unit')->find($delivery);
        if (! $model) {
            return $this->error('not_found', 'Delivery not found.', [], 404);
        }
        if (! $this->policyAllows($request, DeliveryPolicy::class, 'hold', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $service->hold($request->user(), $model, $request->validated()['preference'] ?? null);

        return $this->data(DeliveryPresenter::residentRow($model->refresh()));
    }

    public function release(ReleaseDeliveryRequest $request, int $delivery, DeliveryService $service, AuditWriter $audit): JsonResponse
    {
        $model = Delivery::with('unit')->find($delivery);
        if (! $model) {
            return $this->error('not_found', 'Delivery not found.', [], 404);
        }
        if (! $this->policyAllows($request, DeliveryPolicy::class, 'release', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $namedOccupancyId = $data['named_occupancy_id'] ?? null;

        if ($data['resolution'] === 'hand_to_staff') {
            if (! $this->isRegisteredOccupant($model->estate_id, $model->unit_id, (int) $namedOccupancyId)) {
                // Audit the rejected misrelease attempt (checklist 8).
                $audit->write(
                    action: 'delivery.release_denied',
                    estateId: $model->estate_id,
                    actorId: $request->user()->id,
                    subjectType: 'delivery',
                    subjectId: $model->id,
                    payload: ['named_occupancy_id' => $namedOccupancyId, 'reason' => 'not_a_registered_occupant'],
                );

                return $this->error('validation_failed', 'That occupant is not registered on this unit.',
                    ['named_occupancy_id' => 'not_a_registered_occupant'], 422);
            }
        }

        $service->release($request->user(), $model, $data['resolution'], $namedOccupancyId);

        return $this->data(DeliveryPresenter::residentDetail($model->refresh()->load(['events', 'receivedBy'])));
    }

    private function isRegisteredOccupant(int $estateId, ?int $unitId, int $occupancyId): bool
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('unit_id', $unitId)
            ->where('id', $occupancyId)
            ->where('status', 'active')
            ->exists();
    }

    private function presentCreated(Delivery $delivery): array
    {
        $minted = $delivery->getAttribute('minted_code');

        return array_merge(DeliveryPresenter::residentRow($delivery), [
            'drop_preference' => $delivery->drop_preference,
            'access_code' => $minted ? [
                'id' => $minted['id'],
                'code' => $minted['code'],
                'qr_token' => $minted['qr_token'],
                'purpose' => 'delivery',
                'type' => $minted['type'],
                'max_uses' => $minted['max_uses'],
                'window' => ['starts_at' => $minted['starts_at'], 'ends_at' => $minted['ends_at']],
            ] : null,
        ]);
    }
}
