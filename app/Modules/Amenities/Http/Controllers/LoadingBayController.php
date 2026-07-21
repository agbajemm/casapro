<?php

namespace App\Modules\Amenities\Http\Controllers;

use App\Modules\Amenities\Events\LoadingBaySlotReserved;
use App\Modules\Amenities\Http\Requests\StoreLoadingBayRequest;
use App\Modules\Amenities\Models\LoadingBayReservation;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Loading bay slot reservations (amenities.md). Overlaps on the same bay are rejected
 * under a row-level lock (409, checklist item 7). Reservation fires
 * LoadingBaySlotReserved.
 */
class LoadingBayController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', LoadingBayReservation::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = LoadingBayReservation::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('bay_label'), fn ($q) => $q->where('bay_label', $request->string('bay_label')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (LoadingBayReservation $b) => $this->present($b),
        );
    }

    public function store(StoreLoadingBayRequest $request, AutomationDispatcher $dispatcher): JsonResponse
    {
        if (! $this->allows($request, 'create', LoadingBayReservation::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = app(TenantContext::class)->id();
        $bayLabel = $data['bay_label'] ?? 'bay-1';
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);

        $booking = DB::transaction(function () use ($request, $estateId, $data, $bayLabel, $startsAt, $endsAt) {
            $overlap = LoadingBayReservation::query()
                ->where('estate_id', $estateId)
                ->where('bay_label', $bayLabel)
                ->whereIn('status', LoadingBayReservation::ACTIVE)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                return null;
            }

            return LoadingBayReservation::create([
                'estate_id' => $estateId,
                'unit_id' => $data['unit_id'] ?? null,
                'user_id' => $request->user()->id,
                'bay_label' => $bayLabel,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'reserved',
            ]);
        });

        if (! $booking) {
            return $this->error('conflict', 'That loading bay is already reserved for that window. Pick another time.', [], 409);
        }

        $dispatcher->dispatch(new LoadingBaySlotReserved($estateId, [
            'loading_bay_reservation_id' => $booking->id,
            'unit_id' => $booking->unit_id,
            'bay_label' => $bayLabel,
            'window' => ['starts_at' => $startsAt->toIso8601String(), 'ends_at' => $endsAt->toIso8601String()],
        ]));

        return $this->data($this->present($booking), status: 201);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = LoadingBayReservation::find($id);

        if (! $booking) {
            return $this->error('not_found', 'Loading bay reservation not found.', [], 404);
        }

        if (! $this->allows($request, 'cancel', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $booking->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

        return $this->data($this->present($booking));
    }

    private function present(LoadingBayReservation $b): array
    {
        return [
            'id' => $b->id,
            'unit_id' => $b->unit_id,
            'bay_label' => $b->bay_label,
            'status' => $b->status,
            'starts_at' => $b->starts_at?->toIso8601String(),
            'ends_at' => $b->ends_at?->toIso8601String(),
        ];
    }
}
