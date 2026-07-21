<?php

use App\Modules\Push\Models\PushDelivery;

function seedDelivery(string $status = 'sent', string $category = 'access'): PushDelivery
{
    return PushDelivery::create([
        'estate_id' => 1,
        'user_id' => makeUser()->id,
        'category' => $category,
        'status' => $status,
        'title' => 'Guest at the gate',
        'collapse_key' => 'gate-arrival-1',
        'route' => '/access/gate-logs/1',
    ]);
}

it('lets an hq_admin read the deliveries log', function () {
    seedDelivery('sent');
    seedDelivery('pruned');
    $admin = makeHqAdmin();

    $this->withHeaders(bearer($admin))->getJson('/api/v1/hq/push/deliveries')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'category', 'status', 'collapse_key']], 'meta']);
});

it('lets an hq_admin read the deliverability summary', function () {
    seedDelivery('sent', 'access');
    seedDelivery('sent', 'money');
    seedDelivery('pruned', 'access');
    $admin = makeHqAdmin();

    $this->withHeaders(bearer($admin))->getJson('/api/v1/hq/push/summary')
        ->assertOk()
        ->assertJsonPath('data.sent', 2)
        ->assertJsonPath('data.pruned_tokens', 1)
        ->assertJsonPath('data.by_category.access', 1);
});

it('denies a non-hq token on the deliverability endpoints (403)', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');

    $this->withHeaders(bearer($resident))->getJson('/api/v1/hq/push/deliveries')
        ->assertStatus(403);

    $this->withHeaders(bearer($resident))->getJson('/api/v1/hq/push/summary')
        ->assertStatus(403);
});

it('filters the deliveries log by status', function () {
    seedDelivery('sent');
    seedDelivery('pruned');
    $admin = makeHqAdmin();

    $this->withHeaders(bearer($admin))->getJson('/api/v1/hq/push/deliveries?status=pruned')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'pruned')
        ->assertJsonCount(1, 'data');
});
