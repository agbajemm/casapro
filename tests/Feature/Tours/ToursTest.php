<?php

use App\Modules\Tours\Models\TourPage;
use App\Modules\Tours\Models\TourRequest;

require_once __DIR__.'/../b5_helpers.php';

beforeEach(function () {
    $this->estate = b2_estate('b5-tours-estate');
    $this->unit = b2_unit($this->estate, '12A', 120);
    b2_bind_tenant($this->estate);
    $this->manager = b2_member($this->estate, 'estate_manager');

    TourPage::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'published' => true, 'concierge_enabled' => true,
        'amenities' => ['Pool', 'Gym'], 'gallery' => [], 'virtual_tours' => [],
        'contact' => ['phone' => '+2348090000000', 'email' => 'lease@test.dev'],
    ]);
});

it('serves the public Tours page and creates a request returning an opaque reference', function () {
    $this->getJson('/api/v1/tour/'.$this->estate->slug)
        ->assertOk()
        ->assertJsonPath('data.estate.slug', $this->estate->slug)
        ->assertJsonPath('data.concierge_enabled', true);

    $res = $this->postJson('/api/v1/tour/'.$this->estate->slug.'/requests', [
        'name' => 'Tunde Bello', 'email' => 'tunde@example.com',
        'preferred_dates' => [now()->addWeek()->toDateString()],
        'company_website' => '',
    ])->assertCreated();

    // Opaque reference, no enumerable id, no echoed PII.
    expect($res->json('data.reference'))->toStartWith('TR-');
    $res->assertJsonMissingPath('data.id')->assertJsonMissingPath('data.email');
    expect(TourRequest::withoutEstateScope()->count())->toBe(1);
});

it('silent-drops a Tours request when the honeypot is filled (abuse)', function () {
    $this->postJson('/api/v1/tour/'.$this->estate->slug.'/requests', [
        'name' => 'Bot', 'email' => 'bot@example.com', 'company_website' => 'http://spam.example',
    ])->assertOk();

    // No record written, no reference returned.
    expect(TourRequest::withoutEstateScope()->count())->toBe(0);
});

it('404s the public Tours page when the estate has not opted in', function () {
    TourPage::withoutEstateScope()->where('estate_id', $this->estate->id)->update(['published' => false]);

    $this->getJson('/api/v1/tour/'.$this->estate->slug)->assertNotFound();
});

it('schedules a Tours request and mints a single-use gate pre-clearance code', function () {
    $tr = TourRequest::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'reference' => 'TR-1234',
        'name' => 'Tunde', 'email' => 't@example.com', 'unit_id' => $this->unit->id, 'status' => 'new',
    ]);

    $res = $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/tours/requests/{$tr->id}/schedule", [
            'visit_date' => now()->addWeek()->toDateString(), 'visit_window' => '10:00-11:00',
        ], b2_headers($this->estate))
        ->assertOk();

    expect($res->json('data.status'))->toBe('scheduled')
        ->and($res->json('data.gate_preclearance.code'))->not->toBeNull()
        ->and($res->json('data.gate_preclearance.purpose'))->toBe('tour')
        ->and($res->json('data.gate_preclearance.max_uses'))->toBe(1);
});

it('403s a non-manager working the Tours inbox (abuse)', function () {
    $resident = b2_member($this->estate, 'resident');

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/tours/requests', b2_headers($this->estate))
        ->assertForbidden();
});
