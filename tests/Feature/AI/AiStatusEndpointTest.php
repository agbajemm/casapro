<?php

use App\Modules\AI\Models\AiUsageDaily;
use App\Support\Tenancy\TenantContext;

/*
 * ai.md GET /ai/status: enabled, disabled (no key, HTTP 200), and budget_capped
 * degradation. Never a 4xx/5xx for degradation (SECURITY.md b6 item 13).
 */

function aiHeaders($estate): array
{
    return ['X-Estate-Id' => (string) $estate->id];
}

it('returns the disabled shape with no api key, HTTP 200', function () {
    config()->set('ai.key', null);

    $estate = makeEstate();
    $user = memberOf($estate, 'resident');

    $this->withHeaders(bearer($user) + aiHeaders($estate))
        ->getJson('/api/v1/ai/status')
        ->assertOk()
        ->assertJsonPath('data.status', 'disabled')
        ->assertJsonPath('data.cta', 'Connect CasaPro Intelligence');
});

it('reports enabled status with budget and full degradation when keyed', function () {
    config()->set('ai.key', 'test-key');

    $estate = makeEstate();
    $user = memberOf($estate, 'resident');

    $this->withHeaders(bearer($user) + aiHeaders($estate))
        ->getJson('/api/v1/ai/status')
        ->assertOk()
        ->assertJsonPath('data.status', 'enabled')
        ->assertJsonPath('data.budget.state', 'ok')
        ->assertJsonPath('data.degradation.tier', 'full')
        ->assertJsonPath('data.degradation.surfaces.concierge', 'core')
        ->assertJsonPath('data.degradation.surfaces.manager_copilot', 'deep');
});

it('degrades to budget_capped at 100 percent but still returns HTTP 200', function () {
    config()->set('ai.key', 'test-key');

    $estate = makeEstate(); // testPlan budget is 1,000,000
    $user = memberOf($estate, 'resident');

    app(TenantContext::class)->set($estate);
    AiUsageDaily::create([
        'estate_id' => $estate->id,
        'usage_date' => now()->toDateString(),
        'surface' => 'concierge',
        'model' => config('ai.models.core'),
        'input_tokens' => 1_100_000,
        'output_tokens' => 0,
    ]);

    $this->withHeaders(bearer($user) + aiHeaders($estate))
        ->getJson('/api/v1/ai/status')
        ->assertOk()
        ->assertJsonPath('data.budget.state', 'exceeded')
        ->assertJsonPath('data.degradation.tier', 'budget_capped')
        ->assertJsonPath('data.degradation.surfaces.concierge', 'fast')
        ->assertJsonPath('data.degradation.surfaces.manager_copilot', 'deferred');
});
