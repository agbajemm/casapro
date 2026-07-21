<?php

use App\Modules\Amenities\Models\LiftBooking;
use App\Modules\Amenities\Models\LoadingBayReservation;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M8 Amenities: high-rise lift bookings and loading bay slots (amenities.md Section 2).
 */

beforeEach(function () {
    $this->estate = b2_estate('amenity-lift-estate');
    $this->unit = b2_unit($this->estate, 'L1');
    b2_bind_tenant($this->estate);
});

it('Amenities books the service lift and rejects an overlapping window with 409', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/lift-bookings', ['data' => [
            'move_type' => 'move_in', 'unit_id' => $this->unit->id,
            'starts_at' => now()->addDays(3)->startOfHour()->addHours(9)->toIso8601String(),
            'ends_at' => now()->addDays(3)->startOfHour()->addHours(12)->toIso8601String(),
        ]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.move_type', 'move_in');

    // Overlapping window on the shared lift -> 409.
    $other = b2_member($this->estate, 'resident', b2_unit($this->estate, 'L2'));
    $this->withToken(b2_token($other))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/lift-bookings', ['data' => [
            'move_type' => 'move_out', 'unit_id' => null,
            'starts_at' => now()->addDays(3)->startOfHour()->addHours(10)->toIso8601String(),
            'ends_at' => now()->addDays(3)->startOfHour()->addHours(11)->toIso8601String(),
        ]])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    expect(LiftBooking::query()->where('status', 'confirmed')->count())->toBe(1);
});

it('Amenities cancels a lift booking by its owner', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $booking = LiftBooking::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'user_id' => $resident->id,
        'lift_ref' => 'service-lift', 'move_type' => 'move_in',
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2), 'status' => 'confirmed',
    ]);

    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/lift-bookings/'.$booking->id.'/cancel', ['data' => []])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');
});

it('Amenities reserves a loading bay and rejects an overlapping reservation with 409', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/loading-bays', ['data' => [
            'bay_label' => 'bay-1', 'unit_id' => $this->unit->id,
            'starts_at' => now()->addDays(2)->startOfHour()->addHours(8)->toIso8601String(),
            'ends_at' => now()->addDays(2)->startOfHour()->addHours(10)->toIso8601String(),
        ]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'reserved');

    $other = b2_member($this->estate, 'resident', b2_unit($this->estate, 'L3'));
    $this->withToken(b2_token($other))->withHeaders(b2_headers($this->estate))
        ->postJson('/api/v1/loading-bays', ['data' => [
            'bay_label' => 'bay-1', 'unit_id' => null,
            'starts_at' => now()->addDays(2)->startOfHour()->addHours(9)->toIso8601String(),
            'ends_at' => now()->addDays(2)->startOfHour()->addHours(11)->toIso8601String(),
        ]])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    expect(LoadingBayReservation::query()->where('status', 'reserved')->count())->toBe(1);
});
