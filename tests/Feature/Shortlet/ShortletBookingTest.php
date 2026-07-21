<?php

use App\Models\User;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\BookingCredential;

require_once __DIR__.'/../b5_helpers.php';

beforeEach(function () {
    $this->estate = b2_estate('b5-estate');
    $this->unit = b2_unit($this->estate, '7B', 90);
    b2_bind_tenant($this->estate);
    $this->manager = b2_member($this->estate, 'estate_manager');
    $this->listing = b5_listing($this->estate, $this->unit);
});

function createBooking($test, $key = 'idem-book-1'): array
{
    $res = $test->withToken(b2_token($test->manager))
        ->postJson('/api/v1/shortlet/bookings', [
            'listing_id' => $test->listing->id,
            'stayer_name' => 'Ada Obi',
            'stayer_email' => 'ada+'.$key.'@example.com',
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'guests' => 2,
            'nightly_rate_kobo' => 9_500_000,
        ], b2_headers($test->estate, $key));

    return [$res, $res->json('data.id')];
}

it('creates a Shortlet booking with a server-computed levy', function () {
    [$res] = createBooking($this);

    $res->assertCreated()
        ->assertJsonPath('data.nights', 3)
        ->assertJsonPath('data.levy_per_night_kobo', 500000)
        ->assertJsonPath('data.levy_total_kobo', 1500000) // 500000 * 3 nights, server-side
        ->assertJsonPath('data.subtotal_kobo', 28500000);
    expect($res->json('data.direct_link'))->toContain('/stay/');
});

it('provisions the credential stack on Shortlet check-in and hides the code on owner reads', function () {
    [, $id] = createBooking($this);

    $ci = $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/shortlet/bookings/{$id}/check-in", [], b2_headers($this->estate, 'idem-ci-1'))
        ->assertOk();

    // Full stack, plaintext code returned only in the check-in response.
    expect($ci->json('data.provisioning.gate_code.code'))->not->toBeNull()
        ->and($ci->json('data.provisioning.badge.type'))->toBe('STAYER')
        ->and($ci->json('data.provisioning.wifi_card.ssid'))->not->toBeNull()
        ->and($ci->json('data.provisioning.welcome_pack.house_rules_ack_required'))->toBeTrue();

    // Reveal boundary: owner/manager read returns references only, code null.
    $this->withToken(b2_token($this->manager))
        ->getJson("/api/v1/shortlet/bookings/{$id}", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.provisioning.gate_code.code', null)
        ->assertJsonPath('data.provisioning.gate_code.status', 'active');

    // No plaintext gate code is persisted on the credential row.
    $cred = BookingCredential::withoutEstateScope()->where('booking_id', $id)->where('kind', 'gate_code')->first();
    expect($cred->meta)->not->toHaveKey('code');
});

it('shows the Shortlet stayer their own gate code but 403s a token scoped to another booking', function () {
    [, $idA] = createBooking($this, 'idem-book-A');
    [, $idB] = createBooking($this, 'idem-book-B');

    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/shortlet/bookings/{$idA}/check-in", [], b2_headers($this->estate, 'idem-ci-A'))
        ->assertOk();

    $bookingA = Booking::withoutEstateScope()->find($idA);
    $stayerA = User::where('email', 'ada+idem-book-A@example.com')->first();
    $tokenA = b5_stayer_token($stayerA, $bookingA->occupancy_id);

    // The stayer sees their own plaintext code (they already hold it).
    $this->withToken($tokenA)
        ->getJson("/api/v1/stay/{$idA}", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.provisioning.gate_code.code', fn ($c) => $c !== null);

    // A token scoped to booking A cannot open booking B (IDOR 403).
    $this->withToken($tokenA)
        ->getJson("/api/v1/stay/{$idB}", b2_headers($this->estate))
        ->assertForbidden();
});

it('runs the Shortlet revocation sweep and creates a turnover ticket on checkout', function () {
    [, $id] = createBooking($this);

    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/shortlet/bookings/{$id}/check-in", [], b2_headers($this->estate, 'idem-ci-2'))
        ->assertOk();

    $out = $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/shortlet/bookings/{$id}/checkout", [], b2_headers($this->estate, 'idem-co-2'))
        ->assertOk();

    expect($out->json('data.status'))->toBe('checked_out')
        ->and($out->json('data.turnover.reference'))->not->toBeNull();

    // Every credential is revoked/expired.
    $active = BookingCredential::withoutEstateScope()->where('booking_id', $id)->where('status', 'active')->count();
    expect($active)->toBe(0);
    expect(Booking::withoutEstateScope()->find($id)->stayer_secrets)->toBeNull();
});

it('403s cross-tenant access to Shortlet listings', function () {
    $other = b2_estate('other-estate');

    $this->withToken(b2_token($this->manager))
        ->getJson('/api/v1/shortlet/listings', b2_headers($other))
        ->assertForbidden();
});
