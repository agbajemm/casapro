<?php

namespace App\Modules\Amenities\Services;

use App\Models\User;
use App\Modules\Amenities\Contracts\BookingRefund;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Core\Services\AuditWriter;
use App\Support\Drivers\PaymentDriver;

/**
 * Default booking refund: records a queued refund intent on reservation_payments and,
 * behind the amenities.refund_transfer feature flag, calls the shared PaymentDriver
 * transfer. Keyless default returns status 'queued' so CI is green with zero keys.
 * B2 owns the audited refund rail and may replace this binding (see REQUESTS).
 */
class DefaultBookingRefund implements BookingRefund
{
    public function __construct(
        private PaymentDriver $driver,
        private AuditWriter $audit,
    ) {}

    public function refund(Reservation $reservation, int $amountKobo, User $user): array
    {
        // Mark the settled fee/deposit rows as refunded so the ledger reconciles.
        ReservationPayment::where('reservation_id', $reservation->id)
            ->whereIn('status', ['paid', 'pending'])
            ->update(['status' => 'refunded']);

        $paymentId = ReservationPayment::where('reservation_id', $reservation->id)
            ->whereNotNull('payment_id')
            ->value('payment_id');

        $status = 'queued';

        if ($amountKobo > 0 && config('casapro.features.amenities.refund_transfer', false)) {
            $transfer = $this->driver->transfer(
                $reservation->estate_id,
                [],
                $amountKobo,
                'Amenity booking refund for reservation '.$reservation->id,
            );
            $status = ($transfer['status'] ?? 'queued') === 'success' ? 'processing' : 'queued';
        }

        // Record the queued refund intent as its own reservation_payments row.
        ReservationPayment::create([
            'estate_id' => $reservation->estate_id,
            'reservation_id' => $reservation->id,
            'payment_id' => $paymentId,
            'amount' => $amountKobo,
            'purpose' => 'fee',
            'status' => 'queued',
        ]);

        $this->audit->write(
            action: 'amenity.booking_refund_queued',
            estateId: $reservation->estate_id,
            actorId: $user->id,
            subjectType: Reservation::class,
            subjectId: $reservation->id,
            payload: ['amount' => $amountKobo, 'status' => $status],
        );

        return ['amount' => $amountKobo, 'status' => $status];
    }
}
