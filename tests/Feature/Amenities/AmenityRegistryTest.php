<?php

use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\AmenityRule;
use App\Modules\Amenities\Models\Reservation;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M8 Amenities: registry, rules and availability (amenities.md Sections 2, 3).
 */

beforeEach(function () {
    $this->estate = b2_estate('amenity-reg-estate');
    $this->unit = b2_unit($this->estate, 'R1');
    b2_bind_tenant($this->estate);
});

it('Amenities lets a manager create an amenity but denies a resident', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/amenities', ['data' => [
            'name' => 'Tennis Court', 'kind' => 'tennis', 'location' => 'Block C',
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.name', 'Tennis Court')
        ->assertJsonPath('data.status', 'active');

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/amenities', ['data' => ['name' => 'Sneaky Gym']], b2_headers($this->estate))
        ->assertForbidden();

    // Any member may list the registry.
    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/amenities', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('Amenities lets a manager set booking rules but denies a resident', function () {
    $amenity = Amenity::create(['estate_id' => $this->estate->id, 'name' => 'Event Hall', 'kind' => 'hall', 'status' => 'active']);
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($manager))
        ->putJson('/api/v1/amenities/'.$amenity->id.'/rules', ['data' => [
            'capacity' => 1,
            'slot_length_minutes' => 240,
            'quiet_hours' => ['from' => '23:00', 'to' => '08:00'],
            'fee_kobo' => 5_000_000,
            'deposit_kobo' => 2_000_000,
            'cancel_notice_minutes' => 1440,
        ]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.rules.capacity', 1)
        ->assertJsonPath('data.rules.fee_kobo', 5_000_000)
        ->assertJsonPath('data.rules.quiet_hours.from', '23:00');

    expect(AmenityRule::query()->where('amenity_id', $amenity->id)->count())->toBe(1);

    $this->withToken(b2_token($resident))
        ->putJson('/api/v1/amenities/'.$amenity->id.'/rules', ['data' => ['capacity' => 99, 'slot_length_minutes' => 60]], b2_headers($this->estate))
        ->assertForbidden();
});

it('Amenities availability returns open, full and quiet-hours slot states', function () {
    $amenity = Amenity::create(['estate_id' => $this->estate->id, 'name' => 'Rooftop Pool', 'kind' => 'pool', 'status' => 'active']);
    AmenityRule::create([
        'estate_id' => $this->estate->id, 'amenity_id' => $amenity->id,
        'capacity' => 2, 'slot_length_minutes' => 60, 'quiet_from' => '22:00', 'quiet_to' => '06:00',
        'fee_kobo' => 0, 'deposit_kobo' => 0,
    ]);

    $day = now()->addDay()->startOfDay();

    // Fill the 10:00 slot to capacity.
    Reservation::create([
        'estate_id' => $this->estate->id, 'amenity_id' => $amenity->id, 'user_id' => null,
        'starts_at' => $day->copy()->addHours(10), 'ends_at' => $day->copy()->addHours(11),
        'party_size' => 2, 'status' => 'confirmed',
    ]);

    $resident = b2_member($this->estate, 'resident', $this->unit);

    $response = $this->withToken(b2_token($resident))
        ->getJson('/api/v1/amenities/'.$amenity->id.'/availability?from='.urlencode($day->toIso8601String()).'&to='.urlencode($day->copy()->addDay()->toIso8601String()), b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.amenity_id', $amenity->id);

    $states = collect($response->json('data.slots'))->pluck('state');
    expect($states)->toContain('open')
        ->and($states)->toContain('full')
        ->and($states)->toContain('quiet_hours');
});

it('Amenities usage report is manager-only and supports CSV', function () {
    $amenity = Amenity::create(['estate_id' => $this->estate->id, 'name' => 'Gym', 'kind' => 'gym', 'status' => 'active']);
    AmenityRule::create(['estate_id' => $this->estate->id, 'amenity_id' => $amenity->id, 'capacity' => 5, 'slot_length_minutes' => 60, 'fee_kobo' => 0]);

    Reservation::create([
        'estate_id' => $this->estate->id, 'amenity_id' => $amenity->id, 'user_id' => null,
        'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHour(),
        'party_size' => 3, 'status' => 'checked_in', 'checked_in_at' => now()->subDays(2),
    ]);

    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($manager))
        ->getJson('/api/v1/amenities/reports/usage', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.usage.0.amenity_id', $amenity->id);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/amenities/reports/usage', b2_headers($this->estate))
        ->assertForbidden();

    $csv = $this->withToken(b2_token($manager))
        ->get('/api/v1/amenities/reports/usage?format=csv', b2_headers($this->estate));
    $csv->assertOk();
    expect($csv->headers->get('content-type'))->toContain('text/csv');
});
