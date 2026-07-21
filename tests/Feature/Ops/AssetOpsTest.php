<?php

use App\Modules\Ops\Models\Asset;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M6 Operations: asset registry, service history, preventive schedules (ops.md).
 */

beforeEach(function () {
    $this->estate = b2_estate('ops-asset-estate');
    b2_bind_tenant($this->estate);
});

it('Ops manages the asset registry with service history for facility roles', function () {
    $facility = b2_member($this->estate, 'facility');

    $created = $this->withToken(b2_token($facility))
        ->postJson('/api/v1/assets', ['data' => [
            'name' => 'Main Lift', 'category' => 'lift', 'serial' => 'LX-9', 'location' => 'Core A',
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.category', 'lift')
        ->json('data.id');

    // Log a service event.
    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/assets/'.$created.'/services', ['data' => [
            'performed_by' => 'LiftCare', 'cost' => 2_500_000, 'notes' => 'Annual inspection',
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.cost', 2_500_000);

    // Detail carries the service history.
    $this->withToken(b2_token($facility))
        ->getJson('/api/v1/assets/'.$created, b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.service_count', 1)
        ->assertJsonCount(1, 'data.services');
});

it('Ops soft-deletes an asset', function () {
    $facility = b2_member($this->estate, 'facility');
    $asset = Asset::create(['estate_id' => $this->estate->id, 'name' => 'Old Pump', 'category' => 'pump']);

    $this->withToken(b2_token($facility))
        ->deleteJson('/api/v1/assets/'.$asset->id, [], b2_headers($this->estate))
        ->assertOk();

    expect(Asset::query()->find($asset->id))->toBeNull();
    expect(Asset::withTrashed()->find($asset->id))->not->toBeNull();
});

it('Ops creates a preventive maintenance schedule', function () {
    $facility = b2_member($this->estate, 'facility');
    $asset = Asset::create(['estate_id' => $this->estate->id, 'name' => 'Genset', 'category' => 'genset']);

    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/maintenance-schedules', ['data' => [
            'asset_id' => $asset->id, 'cadence' => 'quarterly', 'next_due_at' => now()->addDays(30)->toIso8601String(),
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.cadence', 'quarterly');
});

it('Ops denies a resident the asset registry (role-gated)', function () {
    $resident = b2_member($this->estate, 'resident');

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/assets', b2_headers($this->estate))
        ->assertForbidden();
});
