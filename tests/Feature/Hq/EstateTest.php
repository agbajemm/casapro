<?php

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;

it('creates an estate through the onboarding wizard', function () {
    $hq = makeHqAdmin();

    $this->withHeaders(bearer($hq))->postJson('/api/v1/hq/estates', [
        'name' => 'Eko Pearl Towers',
        'slug' => 'eko-pearl',
        'type' => 'high_rise',
        'branding' => ['accent_hex' => '#C9A961'],
    ])->assertCreated()
        ->assertJsonPath('data.status', 'onboarding')
        ->assertJsonPath('data.onboarding.step', 'plan');

    expect(Estate::where('slug', 'eko-pearl')->exists())->toBeTrue();
});

it('advances onboarding and activates the estate on completion', function () {
    $hq = makeHqAdmin();
    $estate = makeEstate('to-onboard');
    $estate->update(['status' => 'onboarding', 'settings' => ['onboarding' => ['completed_steps' => ['profile']]]]);

    foreach (['plan', 'features', 'admin'] as $step) {
        $this->withHeaders(bearer($hq))->putJson("/api/v1/hq/estates/{$estate->id}/onboarding", ['step' => $step])->assertOk();
    }

    expect($estate->fresh()->status)->toBe('active');
});

it('assigns a plan and audits the change', function () {
    $hq = makeHqAdmin();
    $estate = makeEstate('plan-estate');
    $plan = Plan::create(['name' => 'Growth', 'slug' => 'growth', 'features' => ['ai' => true]]);

    $this->withHeaders(bearer($hq))->putJson("/api/v1/hq/estates/{$estate->id}/plan", ['plan_id' => $plan->id])
        ->assertOk()->assertJsonPath('data.plan_id', $plan->id);

    expect(AuditLog::where('action', 'estate.plan_changed')->exists())->toBeTrue();
});

it('resolves and overrides feature flags', function () {
    $hq = makeHqAdmin();
    $estate = makeEstate('feature-estate');

    $this->withHeaders(bearer($hq))->putJson("/api/v1/hq/estates/{$estate->id}/features", [
        'overrides' => ['wifi' => false, 'shortlet' => true],
    ])->assertOk()
        ->assertJsonPath('data.resolved.wifi', false)
        ->assertJsonPath('data.source.wifi', 'override');
});

it('abuse: a non-hq token cannot reach any /hq route', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');

    $this->withHeaders(bearer($resident))->getJson('/api/v1/hq/estates')->assertStatus(403);
    $this->withHeaders(bearer($resident))->getJson('/api/v1/hq/metrics')->assertStatus(403);
});

it('returns global metrics for hq', function () {
    $hq = makeHqAdmin();
    makeEstate('m1');
    makeEstate('m2');

    $this->withHeaders(bearer($hq))->getJson('/api/v1/hq/metrics')
        ->assertOk()->assertJsonStructure(['data' => ['estates' => ['total', 'active'], 'units', 'occupancies']]);
});

it('reads the AI usage metering rollup (B6-owned table, read-only)', function () {
    $hq = makeHqAdmin();
    $estate = makeEstate('ai-estate');

    $this->withHeaders(bearer($hq))->getJson("/api/v1/hq/estates/{$estate->id}/ai-usage")
        ->assertOk()
        ->assertJsonStructure([
            'data' => ['range' => ['from', 'to'], 'totals' => ['input_tokens', 'output_tokens', 'cost_estimate'], 'cache' => ['hit_rate'], 'batch_share', 'by_surface'],
            'meta' => ['budget'],
        ]);
});
