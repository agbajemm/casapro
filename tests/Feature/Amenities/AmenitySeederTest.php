<?php

use App\Modules\Amenities\Database\Seeders\AmenitySeeder;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\AmenityRule;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Payments\Models\Payment;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M8 Amenities: the AmenitySeeder is idempotent and no-ops without an estate.
 */

it('Amenities seeder no-ops safely when no estate exists', function () {
    (new AmenitySeeder)->run();

    expect(Amenity::withoutEstateScope()->count())->toBe(0);
});

it('Amenities seeder is idempotent and seeds amenities, rules and a paid booking on the M4 rail', function () {
    $estate = b2_estate('amenity-seed-estate');
    b2_bind_tenant($estate);

    (new AmenitySeeder)->run();
    (new AmenitySeeder)->run(); // second run must not duplicate

    expect(Amenity::query()->count())->toBe(2)
        ->and(AmenityRule::query()->count())->toBe(2)
        ->and(Amenity::query()->where('name', 'Grand Event Hall')->exists())->toBeTrue();

    // The paid event-hall booking rides the M4 rail: a B2 Payment + link rows.
    $payment = Payment::query()->where('purpose', 'amenity_booking')->first();
    expect($payment)->not->toBeNull()
        ->and($payment->unit_id)->toBeNull();

    $reservation = Reservation::query()->where('status', 'pending_payment')->first();
    expect($reservation)->not->toBeNull();
    expect(ReservationPayment::query()->where('reservation_id', $reservation->id)->count())->toBe(2);
});
