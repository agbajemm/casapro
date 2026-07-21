<?php

namespace App\Modules\Amenities\Services;

use App\Models\User;
use App\Modules\Amenities\Contracts\BookingCheckout;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Payments\Models\Payment;
use App\Support\Drivers\PaymentDriver;
use Illuminate\Support\Str;

/**
 * Default booking checkout: rides the shared M4 PaymentDriver and creates a B2
 * Payment plus the M8-owned reservation_payments link row (amenities.md).
 *
 * The Payment carries purpose 'amenity_booking', unit_id=NULL and invoice_id=NULL so
 * B2 reconciliation never credits a resident wallet or invoice. When the Payment
 * settles to 'success', the ModuleBootstrap saved-observer confirms the reservation.
 */
class DefaultBookingCheckout implements BookingCheckout
{
    public function __construct(
        private PaymentDriver $driver,
        private AuditWriter $audit,
    ) {}

    public function charge(Reservation $reservation, int $amountKobo, User $user): array
    {
        $reference = 'amres_'.$reservation->id.'_'.Str::lower(Str::random(6));

        $payment = Payment::create([
            'estate_id' => $reservation->estate_id,
            'unit_id' => null,       // never credits a resident wallet on reconciliation
            'invoice_id' => null,    // not an invoice settlement
            'user_id' => $user->id,
            'reference' => $reference,
            'provider' => config('casapro.features.payments.driver', 'fake'),
            'channel' => 'card',
            'amount' => $amountKobo,
            'status' => 'pending',
            'purpose' => 'amenity_booking',
        ]);

        $init = $this->driver->initializeTransaction(
            $reservation->estate_id,
            $user->email,
            $amountKobo,
            ['payment_reference' => $reference, 'reservation_id' => $reservation->id],
        );

        $payment->forceFill([
            'provider_reference' => $init['reference'] ?? null,
            'authorization_url' => $init['checkout_url'] ?? null,
        ])->save();

        ReservationPayment::create([
            'estate_id' => $reservation->estate_id,
            'reservation_id' => $reservation->id,
            'payment_id' => $payment->id,
            'amount' => $amountKobo,
            'purpose' => 'fee',
            'status' => 'pending',
        ]);

        $this->audit->write(
            action: 'amenity.booking_checkout_initialized',
            estateId: $reservation->estate_id,
            actorId: $user->id,
            subjectType: Reservation::class,
            subjectId: $reservation->id,
            payload: ['payment_id' => $payment->id, 'amount' => $amountKobo],
        );

        return [
            'payment_id' => (int) $payment->id,
            'amount' => $amountKobo,
            'authorization_url' => $payment->authorization_url,
            'status' => 'pending',
        ];
    }
}
