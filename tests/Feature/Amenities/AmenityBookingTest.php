<?php

use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\AmenityRule;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\ReconciliationService;
use App\Support\Drivers\PaymentDriver;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M8 Amenities: booking core and abuse cases (amenities.md, checklist items 7, 8).
 */

beforeEach(function () {
    $this->estate = b2_estate('amenities-estate');
    $this->unit = b2_unit($this->estate, 'A1');
    b2_bind_tenant($this->estate);
});

function amenity_with_rule(int $estateId, array $rule = [], string $name = 'Pool', string $status = 'active'): Amenity
{
    $amenity = Amenity::create([
        'estate_id' => $estateId,
        'name' => $name,
        'kind' => 'pool',
        'status' => $status,
    ]);

    AmenityRule::create(array_merge([
        'estate_id' => $estateId,
        'amenity_id' => $amenity->id,
        'capacity' => 2,
        'slot_length_minutes' => 60,
        'fee_kobo' => 0,
        'deposit_kobo' => 0,
        'cancel_notice_minutes' => 1440,
        'partial_refund_percent' => 50,
    ], $rule));

    return $amenity->fresh('rule');
}

it('Amenities confirms a free booking immediately with a QR token', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 0]);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->withHeaders(b2_headers($this->estate, 'idem-free-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => [
            'starts_at' => now()->addDay()->startOfHour()->addHours(10)->toIso8601String(),
            'party_size' => 1,
        ]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.payment', null)
        ->assertJsonPath('meta.idempotent_replay', false);

    $reservation = Reservation::query()->first();
    expect($reservation->status)->toBe('confirmed')
        ->and($reservation->qr_token)->not->toBeNull();
});

it('Amenities takes a paid booking to pending_payment and rides the M4 rail, confirming on settlement', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 5_000_000, 'deposit_kobo' => 2_000_000, 'capacity' => 1]);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->withHeaders(b2_headers($this->estate, 'idem-paid-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => [
            'starts_at' => now()->addDay()->startOfHour()->addHours(12)->toIso8601String(),
            'party_size' => 1,
        ]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending_payment')
        ->assertJsonPath('data.payment.amount', 5_000_000);

    // The M4 seam created a B2 Payment (purpose amenity_booking, no unit/invoice) and a link.
    $payment = Payment::query()->where('purpose', 'amenity_booking')->first();
    expect($payment)->not->toBeNull()
        ->and($payment->unit_id)->toBeNull()
        ->and($payment->invoice_id)->toBeNull();
    expect(ReservationPayment::query()->where('payment_id', $payment->id)->count())->toBeGreaterThanOrEqual(1);

    // B2 seam guarantee 1: estate_id is always set on the booking Payment (autofilled
    // from the bound TenantContext), so reconciliation and audit are tenant-scoped.
    expect($payment->estate_id)->toBe($this->estate->id);

    // B2 seam guarantee 2: provider_reference persists the EXACT reference the driver
    // returned from initializeTransaction, so the webhook matches. Proven by round-
    // tripping the persisted reference back through the (singleton) driver: a wrong or
    // null reference would not resolve to the exact charged amount.
    expect($payment->provider_reference)->not->toBeNull();
    expect(app(PaymentDriver::class)->verifyTransaction($payment->provider_reference))
        ->toMatchArray(['status' => 'success', 'amount' => 5_000_000]);

    $reservation = Reservation::query()->first();
    expect($reservation->status)->toBe('pending_payment');

    // Settle the payment via the M4 reconciliation rail: the reservation confirms.
    app(ReconciliationService::class)->applyPayment($payment, (int) $payment->amount);

    $reservation->refresh();
    expect($reservation->status)->toBe('confirmed')
        ->and($reservation->qr_token)->not->toBeNull();
    expect(ReservationPayment::query()->where('reservation_id', $reservation->id)->where('purpose', 'fee')->first()->status)->toBe('paid');
});

it('Amenities enforces capacity under lock so the racing loser gets 409 (double-booking)', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 0, 'capacity' => 2]);
    $slot = now()->addDay()->startOfHour()->addHours(9)->toIso8601String();

    $a = b2_member($this->estate, 'resident', $this->unit);
    $b = b2_member($this->estate, 'resident', b2_unit($this->estate, 'A2'));
    $c = b2_member($this->estate, 'resident', b2_unit($this->estate, 'A3'));

    // Two sequential commits fill the capacity of 2.
    $this->withToken(b2_token($a))->withHeaders(b2_headers($this->estate, 'idem-a-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => ['starts_at' => $slot, 'party_size' => 1]])
        ->assertCreated();

    $this->withToken(b2_token($b))->withHeaders(b2_headers($this->estate, 'idem-b-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => ['starts_at' => $slot, 'party_size' => 1]])
        ->assertCreated();

    // The third booking for the same slot loses: 409 conflict.
    $this->withToken(b2_token($c))->withHeaders(b2_headers($this->estate, 'idem-c-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => ['starts_at' => $slot, 'party_size' => 1]])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    expect(Reservation::query()->whereIn('status', Reservation::ACTIVE)->count())->toBe(2);
});

it('Amenities rejects a booking inside quiet hours with 409', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 0, 'quiet_from' => '22:00', 'quiet_to' => '06:00']);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->withHeaders(b2_headers($this->estate, 'idem-quiet-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => [
            'starts_at' => now()->addDay()->startOfDay()->addHours(23)->toIso8601String(),
            'party_size' => 1,
        ]])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});

it('Amenities replays an idempotent booking without creating a second reservation', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 0]);
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $key = 'idem-replay-'.uniqid();
    $body = ['data' => ['starts_at' => now()->addDay()->startOfHour()->addHours(8)->toIso8601String(), 'party_size' => 1]];

    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate, $key))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', $body)
        ->assertCreated()
        ->assertJsonPath('meta.idempotent_replay', false);

    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate, $key))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', $body)
        ->assertCreated()
        ->assertJsonPath('meta.idempotent_replay', true);

    expect(Reservation::query()->count())->toBe(1);
});

it('Amenities cancels a reservation and queues a refund via the M4 seam', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 5_000_000, 'capacity' => 1]);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    // Book (paid) then settle so a fee is on the ledger.
    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate, 'idem-cancel-'.uniqid()))
        ->postJson('/api/v1/amenities/'.$amenity->id.'/bookings', ['data' => [
            'starts_at' => now()->addDays(5)->startOfHour()->addHours(14)->toIso8601String(),
            'party_size' => 1,
        ]])->assertCreated();

    $payment = Payment::query()->where('purpose', 'amenity_booking')->first();
    app(ReconciliationService::class)->applyPayment($payment, (int) $payment->amount);

    $reservation = Reservation::query()->first();

    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/reservations/'.$reservation->id.'/cancel', ['data' => ['reason' => 'Change of plans']])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.refund.status', 'queued');

    expect($reservation->fresh()->status)->toBe('cancelled');
});

it('Amenities check-in is single-window: expired or wrong amenity is 409, valid succeeds', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 0, 'capacity' => 5]);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    // A live reservation whose window covers now.
    $live = Reservation::create([
        'estate_id' => $this->estate->id, 'amenity_id' => $amenity->id, 'unit_id' => $this->unit->id,
        'user_id' => $resident->id, 'starts_at' => now()->subMinutes(10), 'ends_at' => now()->addMinutes(50),
        'party_size' => 1, 'status' => 'confirmed', 'qr_token' => 'amqr_live_token',
    ]);

    // An expired reservation.
    $expired = Reservation::create([
        'estate_id' => $this->estate->id, 'amenity_id' => $amenity->id, 'unit_id' => $this->unit->id,
        'user_id' => $resident->id, 'starts_at' => now()->subHours(3), 'ends_at' => now()->subHours(2),
        'party_size' => 1, 'status' => 'confirmed', 'qr_token' => 'amqr_expired_token',
    ]);

    // Wrong token -> 409.
    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/reservations/'.$live->id.'/check-in', ['data' => ['qr_token' => 'nope']])
        ->assertStatus(409);

    // Wrong amenity -> 409.
    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/reservations/'.$live->id.'/check-in', ['data' => ['qr_token' => 'amqr_live_token', 'amenity_id' => $amenity->id + 999]])
        ->assertStatus(409);

    // Expired window -> 409.
    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/reservations/'.$expired->id.'/check-in', ['data' => ['qr_token' => 'amqr_expired_token']])
        ->assertStatus(409);

    // Valid single-window check-in -> 200.
    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/reservations/'.$live->id.'/check-in', ['data' => ['qr_token' => 'amqr_live_token']])
        ->assertOk()
        ->assertJsonPath('data.status', 'checked_in');
});

it('Amenities lets a resident see and cancel only their own reservation (IDOR 403)', function () {
    $amenity = amenity_with_rule($this->estate->id, ['fee_kobo' => 0]);
    $owner = b2_member($this->estate, 'resident', $this->unit);
    $stranger = b2_member($this->estate, 'resident', b2_unit($this->estate, 'A9'));

    $mine = Reservation::create([
        'estate_id' => $this->estate->id, 'amenity_id' => $amenity->id, 'unit_id' => $this->unit->id,
        'user_id' => $owner->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
        'party_size' => 1, 'status' => 'confirmed', 'qr_token' => 'amqr_mine',
    ]);

    // Owner sees only their own on /me/reservations.
    $this->withToken(b2_token($owner))->getJson('/api/v1/me/reservations', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id);

    // Stranger cannot read it (IDOR -> 403).
    $this->withToken(b2_token($stranger))->getJson('/api/v1/reservations/'.$mine->id, b2_headers($this->estate))
        ->assertForbidden();

    // Stranger cannot cancel it (IDOR -> 403).
    $this->withToken(b2_token($stranger))
        ->postJson('/api/v1/reservations/'.$mine->id.'/cancel', ['data' => []], b2_headers($this->estate))
        ->assertForbidden();
});

it('Amenities denies a member from another estate (cross-tenant 403)', function () {
    amenity_with_rule($this->estate->id, ['fee_kobo' => 0]);
    $other = b2_estate('amenities-estate-b');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/amenities', b2_headers($other))
        ->assertForbidden();
});
