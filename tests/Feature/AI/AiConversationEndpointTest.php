<?php

use App\Modules\AI\Models\AiConversation;

/* ai.md conversation create/list/read, degraded shapes, and the manager_copilot role gate. */

it('creates a concierge conversation when AI is enabled', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');

    $this->withHeaders(bearer($user) + ['X-Estate-Id' => (string) $estate->id])
        ->postJson('/api/v1/ai/conversations', ['surface' => 'concierge'])
        ->assertCreated()
        ->assertJsonPath('data.surface', 'concierge')
        ->assertJsonPath('data.status', 'active');
});

it('returns the disabled shape on create when AI is off', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');

    $this->withHeaders(bearer($user) + ['X-Estate-Id' => (string) $estate->id])
        ->postJson('/api/v1/ai/conversations', ['surface' => 'concierge'])
        ->assertOk()
        ->assertJsonPath('data.status', 'disabled');
});

it('forbids a resident from creating the manager_copilot surface', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');

    $this->withHeaders(bearer($user) + ['X-Estate-Id' => (string) $estate->id])
        ->postJson('/api/v1/ai/conversations', ['surface' => 'manager_copilot'])
        ->assertForbidden();
});

it('allows a manager to create the manager_copilot surface', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');

    $this->withHeaders(bearer($manager) + ['X-Estate-Id' => (string) $estate->id])
        ->postJson('/api/v1/ai/conversations', ['surface' => 'manager_copilot'])
        ->assertCreated()
        ->assertJsonPath('data.surface', 'manager_copilot');
});

it('reads a caller\'s own conversation with its message history', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');
    bindTenant($estate);

    $conv = AiConversation::create(['estate_id' => $estate->id, 'user_id' => $user->id, 'surface' => 'concierge', 'status' => 'active']);
    $conv->messages()->create(['estate_id' => $estate->id, 'role' => 'user', 'text' => 'Hi']);

    $this->withHeaders(bearer($user) + ['X-Estate-Id' => (string) $estate->id])
        ->getJson('/api/v1/ai/conversations/'.$conv->id)
        ->assertOk()
        ->assertJsonPath('data.id', $conv->id)
        ->assertJsonPath('data.messages.0.role', 'user');
});

it('does not let a user read another user\'s conversation', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    $owner = memberOf($estate, 'resident');
    $other = memberOf($estate, 'resident');
    bindTenant($estate);

    $conv = AiConversation::create(['estate_id' => $estate->id, 'user_id' => $owner->id, 'surface' => 'concierge', 'status' => 'active']);

    $this->withHeaders(bearer($other) + ['X-Estate-Id' => (string) $estate->id])
        ->getJson('/api/v1/ai/conversations/'.$conv->id)
        ->assertForbidden();
});
