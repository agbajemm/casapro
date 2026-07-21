<?php

use App\Modules\Community\Models\Broadcast;
use App\Modules\Community\Models\BroadcastDelivery;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: broadcasts (community.md, checklist items 9, 10, 15, 17).
 */

beforeEach(function () {
    $this->estate = b2_estate('community-broadcast-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

it('Community previews a broadcast segment server-side with a small sample', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    b2_member($this->estate, 'resident', $this->unit);
    b2_member($this->estate, 'resident', b2_unit($this->estate, 'U2'));

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/broadcasts/segment-preview', ['data' => [
            'segment' => [],
        ]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonStructure(['data' => ['recipient_count', 'sample', 'channels' => ['in_app', 'email']]]);
});

it('Community denies a resident the broadcast console (management only)', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/broadcasts', b2_headers($this->estate))
        ->assertForbidden();
});

it('Community composes and sends a broadcast, fanning out deliveries once', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    b2_member($this->estate, 'resident', $this->unit);

    $id = $this->withToken(b2_token($manager))
        ->postJson('/api/v1/broadcasts', ['data' => [
            'title' => 'Water maintenance',
            'body' => '<p>Water off Saturday 8am to 12pm.</p>',
            'segment' => [],
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->json('data.id');

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/broadcasts/'.$id.'/send', ['data' => []], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'sent');

    $firstCount = BroadcastDelivery::query()->where('broadcast_id', $id)->count();
    expect($firstCount)->toBeGreaterThan(0);

    // A replayed send is a 409 no-op and does NOT double the fan-out (SEC-P2-08).
    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/broadcasts/'.$id.'/send', ['data' => []], b2_headers($this->estate))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    expect(BroadcastDelivery::query()->where('broadcast_id', $id)->count())->toBe($firstCount);
});

it('Community neutralizes an XSS payload in the stored broadcast body', function () {
    $manager = b2_member($this->estate, 'estate_manager');

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/broadcasts', ['data' => [
            'title' => 'Notice',
            'body' => '<script>alert(1)</script><p onclick="steal()">Hello</p>',
        ]], b2_headers($this->estate))
        ->assertCreated();

    $stored = Broadcast::query()->first()->body;
    expect($stored)->not->toContain('<script>')
        ->and($stored)->not->toContain('onclick')
        ->and($stored)->toContain('Hello');
});

it('Community degrades ai-draft to HTTP 200 ai_disabled without a key', function () {
    $manager = b2_member($this->estate, 'estate_manager');

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/broadcasts/ai-draft', ['data' => [
            'bullets' => ['pool closed for repairs', 'reopens next week'],
        ]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'ai_disabled');
});

it('Community denies a manager from another estate (cross-tenant 403)', function () {
    $other = b2_estate('community-broadcast-estate-b');
    $manager = b2_member($this->estate, 'estate_manager');

    $this->withToken(b2_token($manager))
        ->getJson('/api/v1/broadcasts', b2_headers($other))
        ->assertForbidden();
});
