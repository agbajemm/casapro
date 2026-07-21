<?php

namespace App\Modules\Amenities\Services;

use App\Models\User;
use App\Modules\Amenities\Contracts\BookingCheckout;
use App\Modules\Amenities\Contracts\BookingRefund;
use App\Modules\Amenities\Events\BookingCancelled;
use App\Modules\Amenities\Events\BookingCheckedIn;
use App\Modules\Amenities\Events\BookingConfirmed;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Amenities\Support\BookingConflictException;
use App\Modules\Amenities\Support\QuietHours;
use App\Modules\Core\Automation\AutomationDispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The booking core (amenities.md, checklist items 7 and 8). Capacity is enforced
 * under a row-level lock so two racing bookings cannot both take the last place; the
 * loser gets a BookingConflictException (mapped to 409). Free bookings confirm
 * immediately; paid bookings ride the M4 checkout seam and confirm when the linked
 * Payment settles (see ModuleBootstrap saved-observer). Refunds ride the M4 refund
 * seam. QR check-in is single-window.
 */
class ReservationService
{
    public function __construct(
        private BookingCheckout $checkout,
        private BookingRefund $refunds,
        private AutomationDispatcher $dispatcher,
    ) {}

    /**
     * @param  array{starts_at:string, party_size?:int}  $data
     * @return array{reservation:Reservation, payment:?array}
     */
    public function book(User $user, Amenity $amenity, ?int $unitId, array $data): array
    {
        if ($amenity->status !== 'active') {
            throw new BookingConflictException('This amenity is not open for booking.');
        }

        $rule = $amenity->rule;
        $capacity = (int) ($rule->capacity ?? 1);
        $slotLength = (int) ($rule->slot_length_minutes ?? 60);
        $feeKobo = (int) ($rule->fee_kobo ?? 0);
        $depositKobo = (int) ($rule->deposit_kobo ?? 0);

        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addMinutes($slotLength);
        $partySize = max(1, (int) ($data['party_size'] ?? 1));

        if ($rule && QuietHours::covers($rule->quiet_from, $rule->quiet_to, $startsAt)) {
            throw new BookingConflictException('That slot falls in quiet hours. Pick another time.');
        }

        if ($rule && ! QuietHours::withinOperating($rule->open_from, $rule->open_to, $startsAt)) {
            throw new BookingConflictException('That slot is outside the amenity opening hours.');
        }

        return DB::transaction(function () use ($user, $amenity, $unitId, $startsAt, $endsAt, $partySize, $capacity, $feeKobo, $depositKobo) {
            // Serialize concurrent bookings on this amenity.
            Amenity::where('id', $amenity->id)->lockForUpdate()->first();

            $this->assertNoOwnOverlap($amenity->estate_id, $user->id, $startsAt, $endsAt);
            $this->assertCapacity($amenity, $startsAt, $endsAt, $partySize, $capacity);

            $reservation = Reservation::create([
                'estate_id' => $amenity->estate_id,
                'amenity_id' => $amenity->id,
                'unit_id' => $unitId,
                'user_id' => $user->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'party_size' => $partySize,
                'status' => 'pending_payment',
            ]);

            if ($feeKobo <= 0) {
                // Free amenity: confirm immediately.
                $reservation->forceFill(['status' => 'confirmed', 'qr_token' => $this->mintToken()])->save();
                $this->fireConfirmed($reservation);

                return ['reservation' => $reservation, 'payment' => null];
            }

            // Paid amenity: ride the M4 checkout seam; confirmation follows settlement.
            $payload = $this->checkout->charge($reservation, $feeKobo, $user);

            if ($depositKobo > 0) {
                ReservationPayment::create([
                    'estate_id' => $reservation->estate_id,
                    'reservation_id' => $reservation->id,
                    'payment_id' => $payload['payment_id'] ?? null,
                    'amount' => $depositKobo,
                    'purpose' => 'deposit',
                    'status' => 'pending',
                ]);
            }

            return ['reservation' => $reservation, 'payment' => $payload];
        });
    }

    /**
     * Reschedule to a new window. The fee delta is zero within the same amenity/rule,
     * so this moves the slot after re-checking capacity under lock. The route carries
     * EnsureIdempotency so a replay that would move money is replay-safe.
     *
     * @param  array{starts_at:string, party_size?:int}  $data
     */
    public function reschedule(User $user, Reservation $reservation, array $data): Reservation
    {
        $amenity = Amenity::findOrFail($reservation->amenity_id);
        $rule = $amenity->rule;
        $slotLength = (int) ($rule->slot_length_minutes ?? 60);

        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addMinutes($slotLength);
        $partySize = max(1, (int) ($data['party_size'] ?? $reservation->party_size));

        if ($rule && QuietHours::covers($rule->quiet_from, $rule->quiet_to, $startsAt)) {
            throw new BookingConflictException('That slot falls in quiet hours. Pick another time.');
        }

        return DB::transaction(function () use ($amenity, $reservation, $user, $startsAt, $endsAt, $partySize, $rule) {
            Amenity::where('id', $amenity->id)->lockForUpdate()->first();

            $this->assertNoOwnOverlap($amenity->estate_id, $user->id, $startsAt, $endsAt, $reservation->id);
            $this->assertCapacity($amenity, $startsAt, $endsAt, $partySize, (int) ($rule->capacity ?? 1), $reservation->id);

            $reservation->forceFill([
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'party_size' => $partySize,
            ])->save();

            return $reservation->refresh();
        });
    }

    /**
     * Cancel a reservation. Computes the refund server-side per the amenity rule
     * (full before the notice window, partial within it, none after start) and rides
     * the M4 refund seam. Frees the slot and fires BookingCancelled.
     *
     * @param  array{reason?:string}  $data
     * @return array{reservation:Reservation, refund:array{amount:int, status:string}}
     */
    public function cancel(User $user, Reservation $reservation, array $data): array
    {
        $amenity = Amenity::findOrFail($reservation->amenity_id);
        $rule = $amenity->rule;

        $refundAmount = $this->computeRefund($reservation, $rule);

        $result = DB::transaction(function () use ($user, $reservation, $refundAmount, $data) {
            $reservation->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $data['reason'] ?? null,
            ])->save();

            $refund = $this->refunds->refund($reservation, $refundAmount, $user);

            $this->dispatcher->dispatch(new BookingCancelled($reservation->estate_id, [
                'reservation_id' => $reservation->id,
                'amenity_id' => $reservation->amenity_id,
                'unit_id' => $reservation->unit_id,
                'refund_amount' => $refund['amount'],
            ]));

            return $refund;
        });

        return ['reservation' => $reservation, 'refund' => $result];
    }

    /**
     * Single-window QR check-in (checklist item 8). Validates the token, that the
     * amenity matches, and that now is inside the booked window. Anything else is a
     * 409 conflict.
     *
     * @param  array{qr_token:string, amenity_id?:int}  $data
     */
    public function checkIn(User $user, Reservation $reservation, array $data): Reservation
    {
        if ($reservation->status === 'checked_in') {
            throw new BookingConflictException('This reservation has already been checked in.');
        }

        if ($reservation->status !== 'confirmed') {
            throw new BookingConflictException('This reservation is not confirmed for check-in.');
        }

        if (! $reservation->qr_token || ! hash_equals((string) $reservation->qr_token, (string) ($data['qr_token'] ?? ''))) {
            throw new BookingConflictException('That QR code does not match this reservation.');
        }

        if (isset($data['amenity_id']) && (int) $data['amenity_id'] !== (int) $reservation->amenity_id) {
            throw new BookingConflictException('That QR code is for a different amenity.');
        }

        $now = now();
        if ($reservation->starts_at && $now->lt($reservation->starts_at)) {
            throw new BookingConflictException('It is too early to check in for this booking.');
        }
        if ($reservation->ends_at && $now->gt($reservation->ends_at)) {
            throw new BookingConflictException('That check-in window has expired.');
        }

        $reservation->forceFill(['status' => 'checked_in', 'checked_in_at' => $now])->save();

        $this->dispatcher->dispatch(new BookingCheckedIn($reservation->estate_id, [
            'reservation_id' => $reservation->id,
            'amenity_id' => $reservation->amenity_id,
            'unit_id' => $reservation->unit_id,
        ]));

        return $reservation;
    }

    /**
     * Confirm a reservation whose paid checkout has settled. Invoked from the
     * ModuleBootstrap Payment saved-observer. Idempotent: only a pending_payment
     * reservation is advanced.
     */
    public function confirmFromPayment(int $paymentId): void
    {
        $link = ReservationPayment::withoutEstateScope()
            ->where('payment_id', $paymentId)
            ->where('purpose', 'fee')
            ->first();

        if (! $link) {
            return;
        }

        $reservation = Reservation::withoutEstateScope()->find($link->reservation_id);

        if (! $reservation || $reservation->status !== 'pending_payment') {
            return;
        }

        ReservationPayment::withoutEstateScope()
            ->where('reservation_id', $reservation->id)
            ->where('status', 'pending')
            ->update(['status' => 'paid']);

        $reservation->forceFill(['status' => 'confirmed', 'qr_token' => $this->mintToken()])->save();

        $this->fireConfirmed($reservation);
    }

    private function assertNoOwnOverlap(int $estateId, int $userId, Carbon $startsAt, Carbon $endsAt, ?int $exceptId = null): void
    {
        $exists = Reservation::query()
            ->where('estate_id', $estateId)
            ->where('user_id', $userId)
            ->whereIn('status', Reservation::ACTIVE)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw new BookingConflictException('You already have a booking that overlaps this slot.');
        }
    }

    private function assertCapacity(Amenity $amenity, Carbon $startsAt, Carbon $endsAt, int $partySize, int $capacity, ?int $exceptId = null): void
    {
        $booked = (int) Reservation::query()
            ->where('estate_id', $amenity->estate_id)
            ->where('amenity_id', $amenity->id)
            ->whereIn('status', Reservation::ACTIVE)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->lockForUpdate()
            ->sum('party_size');

        if ($booked + $partySize > $capacity) {
            throw new BookingConflictException();
        }
    }

    private function computeRefund(Reservation $reservation, $rule): int
    {
        $feePaid = (int) ReservationPayment::query()
            ->where('reservation_id', $reservation->id)
            ->whereIn('purpose', ['fee', 'deposit'])
            ->whereIn('status', ['paid', 'pending'])
            ->sum('amount');

        if ($feePaid <= 0) {
            return 0;
        }

        $now = now();

        // After the booking has started: no refund.
        if ($reservation->starts_at && $now->gte($reservation->starts_at)) {
            return 0;
        }

        $noticeMinutes = (int) ($rule->cancel_notice_minutes ?? 1440);
        $partialPercent = (int) ($rule->partial_refund_percent ?? 50);

        if ($reservation->starts_at) {
            $minutesToStart = $now->diffInMinutes($reservation->starts_at, false);

            if ($minutesToStart >= $noticeMinutes) {
                return $feePaid; // full refund, cancelled with enough notice
            }

            return intdiv($feePaid * $partialPercent, 100); // partial within the notice window
        }

        return $feePaid;
    }

    private function fireConfirmed(Reservation $reservation): void
    {
        $this->dispatcher->dispatch(new BookingConfirmed($reservation->estate_id, [
            'reservation_id' => $reservation->id,
            'amenity_id' => $reservation->amenity_id,
            'unit_id' => $reservation->unit_id,
            'window' => [
                'starts_at' => $reservation->starts_at?->toIso8601String(),
                'ends_at' => $reservation->ends_at?->toIso8601String(),
            ],
        ]));
    }

    private function mintToken(): string
    {
        return 'amqr_'.Str::lower(Str::random(24));
    }
}
