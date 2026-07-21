<?php

namespace App\Modules\Amenities\Http\Controllers;

use App\Modules\Amenities\Http\Requests\CancelReservationRequest;
use App\Modules\Amenities\Http\Requests\CheckInRequest;
use App\Modules\Amenities\Http\Requests\RescheduleReservationRequest;
use App\Modules\Amenities\Http\Requests\StoreBookingRequest;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Amenities\Notifications\BookingConfirmedNotification;
use App\Modules\Amenities\Services\ReservationService;
use App\Modules\Amenities\Support\BookingConflictException;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\NotificationWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reservations (amenities.md, checklist items 1, 7, 8). The console list is
 * management-only; /me/reservations is the caller's own. Bookings are IDEMPOTENT and
 * conflict-safe (409 under lock); paid bookings ride the M4 checkout seam. QR check-in
 * is single-window. Residents view and cancel only their own reservations.
 */
class ReservationController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Reservation::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Reservation::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('amenity'), fn ($q) => $q->where('amenity_id', $request->integer('amenity')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->string('date')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Reservation $r) => $this->summary($r),
        );
    }

    public function own(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewOwn', Reservation::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Reservation::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Reservation $r) => $this->summary($r),
        );
    }

    public function book(StoreBookingRequest $request, int $id, ReservationService $service, NotificationWriter $writer): JsonResponse
    {
        if (! $this->allows($request, 'create', Reservation::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $amenity = Amenity::with('rule')->find($id);

        if (! $amenity) {
            return $this->error('not_found', 'Amenity not found.', [], 404);
        }

        $data = $request->validated();

        try {
            $result = $service->book($request->user(), $amenity, $data['unit_id'] ?? null, $data);
        } catch (BookingConflictException $e) {
            return $this->error('conflict', $e->getMessage(), [], 409);
        }

        $reservation = $result['reservation'];

        if ($reservation->status === 'confirmed') {
            (new BookingConfirmedNotification($reservation->estate_id, (int) $reservation->id, (string) $amenity->name))
                ->deliver($writer, (int) $reservation->user_id);
        }

        return $this->data(
            $this->detail($reservation->refresh(), $result['payment']),
            meta: ['idempotent_replay' => false],
            status: 201,
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return $this->error('not_found', 'Reservation not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $reservation)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($reservation, null, withQr: true));
    }

    public function cancel(CancelReservationRequest $request, int $id, ReservationService $service): JsonResponse
    {
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return $this->error('not_found', 'Reservation not found.', [], 404);
        }

        if (! $this->allows($request, 'cancel', $reservation)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if (in_array($reservation->status, ['cancelled', 'checked_in'], true)) {
            return $this->error('conflict', 'This reservation can no longer be cancelled.', [], 409);
        }

        $result = $service->cancel($request->user(), $reservation, $request->validated());

        return $this->data([
            'id' => (int) $reservation->id,
            'status' => 'cancelled',
            'refund' => $result['refund'],
        ]);
    }

    public function reschedule(RescheduleReservationRequest $request, int $id, ReservationService $service): JsonResponse
    {
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return $this->error('not_found', 'Reservation not found.', [], 404);
        }

        if (! $this->allows($request, 'reschedule', $reservation)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if (in_array($reservation->status, ['cancelled', 'checked_in'], true)) {
            return $this->error('conflict', 'This reservation can no longer be rescheduled.', [], 409);
        }

        try {
            $updated = $service->reschedule($request->user(), $reservation, $request->validated());
        } catch (BookingConflictException $e) {
            return $this->error('conflict', $e->getMessage(), [], 409);
        }

        return $this->data($this->detail($updated, null, withQr: true), meta: ['idempotent_replay' => false]);
    }

    public function checkIn(CheckInRequest $request, int $id, ReservationService $service): JsonResponse
    {
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return $this->error('not_found', 'Reservation not found.', [], 404);
        }

        if (! $this->allows($request, 'checkIn', $reservation)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        try {
            $checked = $service->checkIn($request->user(), $reservation, $request->validated());
        } catch (BookingConflictException $e) {
            return $this->error('conflict', $e->getMessage(), [], 409);
        }

        return $this->data($this->detail($checked, null, withQr: true));
    }

    private function summary(Reservation $r): array
    {
        return [
            'id' => $r->id,
            'amenity_id' => $r->amenity_id,
            'unit_id' => $r->unit_id,
            'user_id' => $r->user_id,
            'status' => $r->status,
            'starts_at' => $r->starts_at?->toIso8601String(),
            'ends_at' => $r->ends_at?->toIso8601String(),
            'party_size' => (int) $r->party_size,
        ];
    }

    /** @param array<string,mixed>|null $payment */
    private function detail(Reservation $r, ?array $payment = null, bool $withQr = false): array
    {
        $detail = $this->summary($r) + [
            'qr_token' => $r->qr_token,
            'checked_in_at' => $r->checked_in_at?->toIso8601String(),
            'payment' => $payment ? [
                'payment_id' => $payment['payment_id'] ?? null,
                'amount' => $payment['amount'] ?? null,
                'authorization_url' => $payment['authorization_url'] ?? null,
            ] : null,
        ];

        if ($withQr) {
            $detail['payments'] = ReservationPayment::where('reservation_id', $r->id)->get()
                ->map(fn (ReservationPayment $p) => [
                    'purpose' => $p->purpose,
                    'amount' => (int) $p->amount,
                    'status' => $p->status,
                    'payment_id' => $p->payment_id,
                ])->all();
        }

        return $detail;
    }
}
