<?php

use App\Modules\Access\Models\AccessCode;
use App\Modules\Badge\Models\Badge;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\BookingCredential;
use App\Modules\Wifi\Models\WifiCredential;

require_once __DIR__.'/../b5_helpers.php';

/*
 * Integration proof: with B3/B2 complete, check-in provisioning now flows through
 * the real Access/Badge/WiFi adapters (not the B5 fakes). A real access_codes row
 * and a real wifi_credentials row are written, and the booking's stored credential
 * references point at those rows (not the fake "ac_stay_"/"wifi_" sentinels).
 */

beforeEach(function () {
    $this->estate = b2_estate('b5-integ-estate');
    $this->unit = b2_unit($this->estate, '12C', 110);
    b2_bind_tenant($this->estate);
    $this->manager = b2_member($this->estate, 'estate_manager');
    $this->listing = b5_listing($this->estate, $this->unit);
});

function integCheckIn($test): Booking
{
    $create = $test->withToken(b2_token($test->manager))
        ->postJson('/api/v1/shortlet/bookings', [
            'listing_id' => $test->listing->id,
            'stayer_name' => 'Ada Obi',
            'stayer_email' => 'ada-integ@example.com',
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'guests' => 2,
            'nightly_rate_kobo' => 9_500_000,
        ], b2_headers($test->estate, 'idem-integ-book'))
        ->assertCreated();

    $id = $create->json('data.id');

    $test->withToken(b2_token($test->manager))
        ->postJson("/api/v1/shortlet/bookings/{$id}/check-in", [], b2_headers($test->estate, 'idem-integ-ci'))
        ->assertOk();

    return Booking::withoutEstateScope()->findOrFail($id);
}

it('provisions a REAL access code row and wifi card reference at check-in', function () {
    $booking = integCheckIn($this);

    // A real access_codes row exists for the host unit (purpose stayer, active).
    $code = AccessCode::withoutEstateScope()
        ->where('estate_id', $this->estate->id)
        ->where('unit_id', $this->unit->id)
        ->where('purpose', 'stayer')
        ->where('status', 'active')
        ->first();

    expect($code)->not->toBeNull();

    // The stored gate_code credential points at that real row, not a fake sentinel.
    $gateCred = BookingCredential::withoutEstateScope()
        ->where('booking_id', $booking->id)->where('kind', 'gate_code')->first();

    expect($gateCred->reference)->toBe('ac_'.$code->id)
        ->and($gateCred->reference)->not->toStartWith('ac_stay_'); // fake shape

    // The plaintext code the stayer holds decrypts to the real row's code.
    expect($booking->stayer_secrets['gate_code'])->toBe($code->code);

    // A real wifi_credentials row exists, occupancy-bound to the booking.
    $wifi = WifiCredential::withoutEstateScope()
        ->where('estate_id', $this->estate->id)
        ->where('occupancy_id', $booking->occupancy_id)
        ->first();

    expect($wifi)->not->toBeNull();

    $wifiCred = BookingCredential::withoutEstateScope()
        ->where('booking_id', $booking->id)->where('kind', 'wifi')->first();

    expect($wifiCred->reference)->toBe('wc_'.$wifi->id)
        ->and($wifiCred->reference)->not->toStartWith('wifi_'); // fake shape

    // A real badge row exists for the stayer's occupancy.
    $badge = Badge::withoutEstateScope()->where('occupancy_id', $booking->occupancy_id)->first();
    expect($badge)->not->toBeNull();

    $badgeCred = BookingCredential::withoutEstateScope()
        ->where('booking_id', $booking->id)->where('kind', 'badge')->first();
    expect($badgeCred->reference)->toBe('bdg_'.$badge->id);
});

it('revokes the real access code and retires the real wifi credential on checkout', function () {
    $booking = integCheckIn($this);

    $out = $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/shortlet/bookings/{$booking->id}/checkout", [], b2_headers($this->estate, 'idem-integ-co'))
        ->assertOk();

    $code = AccessCode::withoutEstateScope()
        ->where('estate_id', $this->estate->id)->where('purpose', 'stayer')->first();
    $wifi = WifiCredential::withoutEstateScope()
        ->where('estate_id', $this->estate->id)->where('occupancy_id', $booking->occupancy_id)->first();
    $badge = Badge::withoutEstateScope()->where('occupancy_id', $booking->occupancy_id)->first();

    expect($code->status)->toBe('revoked')
        ->and($wifi->status)->toBe('expired')
        ->and($badge->status)->toBe('REVOKED');

    // A REAL B4 Ops turnover ticket was opened for the unit (category cleaning).
    $ticket = Ticket::withoutEstateScope()
        ->where('estate_id', $this->estate->id)
        ->where('unit_id', $this->unit->id)
        ->where('category', 'cleaning')
        ->first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->status)->toBe('open')
        ->and($out->json('data.turnover.reference'))->toBe($ticket->reference)
        ->and($out->json('data.turnover.reference'))->toStartWith('TKT-'); // real Ops reference
});
