<?php

use App\Modules\Ops\Models\Vendor;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M6 Operations: vendor registry and document expiry alerts (ops.md, item 5).
 */

beforeEach(function () {
    $this->estate = b2_estate('ops-vendor-estate');
    b2_bind_tenant($this->estate);
});

it('Ops denies a resident the vendor registry (role-gated)', function () {
    $resident = b2_member($this->estate, 'resident');

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/vendors', b2_headers($this->estate))
        ->assertForbidden();
});

it('Ops creates a vendor and flags an expiring document', function () {
    $facility = b2_member($this->estate, 'facility');

    $vendorId = $this->withToken(b2_token($facility))
        ->postJson('/api/v1/vendors', ['data' => ['name' => 'LiftCare', 'category' => 'lift']], b2_headers($this->estate))
        ->assertCreated()
        ->json('data.id');

    // Document expiring inside the 7-day alert band.
    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/vendors/'.$vendorId.'/documents', ['data' => [
            'kind' => 'insurance', 'upload_token' => 'utok_ins', 'expires_at' => now()->addDays(5)->toDateString(),
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'expiring')
        ->assertJsonPath('data.alert_level', 7);

    // The vendor doc_status rolls up to expiring.
    $this->withToken(b2_token($facility))
        ->getJson('/api/v1/vendors/'.$vendorId.'/documents', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect(Vendor::query()->find($vendorId)->doc_status)->toBe('expiring');
});
