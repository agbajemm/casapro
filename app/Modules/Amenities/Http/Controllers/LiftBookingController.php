<?php

namespace App\Modules\Amenities\Http\Controllers;

use App\Modules\Amenities\Events\LiftBookingConfirmed;
use App\Modules\Amenities\Http\Requests\StoreLiftBookingRequest;
use App\Modules\Amenities\Models\LiftBooking;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * High-rise service-lift bookings (amenities.md). Overlaps on the shared lift are
 * rejected under a row-level lock (409, checklist item 7). Confirmation fires
 * LiftBookingConfirmed, which can drive the M1 move-in flow linkage downstream.
 */
class LiftBookingController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', LiftBooking::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = LiftBooking::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (LiftBooking $b) => $this->present($b),
        );
    }

    public function store(StoreLiftBookingRequest $request, AutomationDispatcher $dispatcher): JsonResponse
    {
        if (! $this->allows($request, 'create', LiftBooking::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = app(TenantContext::class)->id();
        $liftRef = $data['lift_ref'] ?? 'service-lift';
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);

        $booking = DB::transaction(function () use ($request, $estateId, $data, $liftRef, $startsAt, $endsAt) {
            $overlap = LiftBooking::query()
                ->where('estate_id', $estateId)
                ->where('lift_ref', $liftRef)
                ->whereIn('status', LiftBooking::ACTIVE)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                return null;
            }

            return LiftBooking::create([
                'estate_id' => $estateId,
                'unit_id' => $data['unit_id'] ?? null,
                'user_id' => $request->user()->id,
                'lift_ref' => $liftRef,
                'move_type' => $data['move_type'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'confirmed',
            ]);
        });

        if (! $booking) {
            return $this->error('conflict', 'The lift is already booked for that window. Pick another time.', [], 409);
        }

        $dispatcher->dispatch(new LiftBookingConfirmed($estateId, [
            'lift_booking_id' => $booking->id,
            'unit_id' => $booking->unit_id,
            'move_type' => $booking->move_type,
            'window' => ['starts_at' => $startsAt->toIso8601String(), 'ends_at' => $endsAt->toIso8601String()],
        ]));

        return $this->data($this->present($booking), status: 201);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = LiftBooking::find($id);

        if (! $booking) {
            return $this->error('not_found', 'Lift booking not found.', [], 404);
        }

        if (! $this->allows($request, 'cancel', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $booking->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

        return $this->data($this->present($booking));
    }

    private function present(LiftBooking $b): array
    {
        return [
            'id' => $b->id,
            'unit_id' => $b->unit_id,
            'lift_ref' => $b->lift_ref,
            'move_type' => $b->move_type,
            'status' => $b->status,
            'starts_at' => $b->starts_at?->toIso8601String(),
            'ends_at' => $b->ends_at?->toIso8601String(),
        ];
    }
}
