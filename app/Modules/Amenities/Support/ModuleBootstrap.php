<?php

namespace App\Modules\Amenities\Support;

use App\Modules\AI\Contracts\AmenityService;
use App\Modules\Amenities\Contracts\BookingCheckout;
use App\Modules\Amenities\Contracts\BookingRefund;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\LiftBooking;
use App\Modules\Amenities\Models\LoadingBayReservation;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Policies\AmenityPolicy;
use App\Modules\Amenities\Policies\LiftBookingPolicy;
use App\Modules\Amenities\Policies\LoadingBayPolicy;
use App\Modules\Amenities\Policies\ReservationPolicy;
use App\Modules\Amenities\Services\AmenityServiceAdapter;
use App\Modules\Amenities\Services\DefaultBookingCheckout;
use App\Modules\Amenities\Services\DefaultBookingRefund;
use App\Modules\Amenities\Services\ReservationService;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Gate;

/**
 * One-time boot wiring for M8 Amenities, invoked from app/Modules/Amenities/api.php.
 * Registers the amenities policy map, binds the M4 booking-checkout/refund seams and
 * the real AmenityService over B6's stub, and registers a Payment saved-observer that
 * confirms a paid reservation when its linked B2 Payment settles. Per-app-instance
 * guard so it re-registers on the rebuilt test container (mirrors the M6/M7 pattern).
 */
class ModuleBootstrap
{
    public static function boot(): void
    {
        if (app()->bound('casapro.amenities.booted')) {
            return;
        }
        app()->instance('casapro.amenities.booted', true);

        self::registerPolicies();
        self::bindSeams();
        self::observePaymentSettlement();
    }

    private static function registerPolicies(): void
    {
        // Policies Gate resolves from a model argument. AmenityRulePolicy keys off the
        // parent amenity and is invoked directly via policyAllows() in the controller.
        $map = [
            Amenity::class => AmenityPolicy::class,
            Reservation::class => ReservationPolicy::class,
            LiftBooking::class => LiftBookingPolicy::class,
            LoadingBayReservation::class => LoadingBayPolicy::class,
        ];

        foreach ($map as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    private static function bindSeams(): void
    {
        // M8 booking-money seams: default adapters ride the shared M4 PaymentDriver.
        // B2 may confirm or replace these bindings (see REQUESTS).
        app()->bind(BookingCheckout::class, DefaultBookingCheckout::class);
        app()->bind(BookingRefund::class, DefaultBookingRefund::class);

        // Real AmenityService over B6's AmenityServiceStub (scoped to the caller).
        app()->bind(AmenityService::class, AmenityServiceAdapter::class);
    }

    /**
     * Observe B2's Payment model at runtime (without editing B2): when a Payment with
     * purpose 'amenity_booking' transitions to 'success', confirm the linked
     * reservation. Registered per app instance so it rebinds on the test container.
     */
    private static function observePaymentSettlement(): void
    {
        Payment::saved(function (Payment $payment): void {
            if (
                $payment->wasChanged('status')
                && $payment->status === 'success'
                && $payment->purpose === 'amenity_booking'
            ) {
                app(ReservationService::class)->confirmFromPayment((int) $payment->id);
            }
        });
    }
}
