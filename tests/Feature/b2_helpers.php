<?php

/*
 * Shared helpers for the B2 (Billing, Payments, Utilities) test suites. Guarded
 * by function_exists so multiple test files can require_once this safely.
 */

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;

if (! function_exists('b2_estate')) {
    function b2_estate(string $slug = 'b2-estate'): Estate
    {
        $plan = Plan::firstOrCreate(['slug' => 'b2-plan'], ['name' => 'B2 Plan', 'features' => [], 'ai_daily_token_budget' => 0]);

        return Estate::create([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'type' => 'high_rise',
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);
    }
}

if (! function_exists('b2_unit')) {
    function b2_unit(Estate $estate, string $label = 'U1', float $sqm = 120): Unit
    {
        $building = Building::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Tower B2'],
            ['label' => 'B'],
        );

        return Unit::withoutEstateScope()->create([
            'estate_id' => $estate->id,
            'building_id' => $building->id,
            'label' => $label,
            'type' => '3br',
            'sqm' => $sqm,
        ]);
    }
}

if (! function_exists('b2_member')) {
    /** Create a user with an active estate membership role, optionally occupying a unit. */
    function b2_member(Estate $estate, string $role = 'resident', ?Unit $unit = null): User
    {
        $user = User::create([
            'name' => ucfirst($role).' '.substr(md5(uniqid('', true)), 0, 5),
            'email' => $role.'-'.uniqid('', true).'@b2.test',
            'password' => 'secretpass123',
        ]);

        $estate->members()->attach($user->id, ['role' => $role, 'status' => 'active']);

        if ($unit) {
            UnitOccupancy::withoutEstateScope()->create([
                'estate_id' => $estate->id,
                'unit_id' => $unit->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'status' => 'active',
                'starts_at' => now()->subMonths(3),
            ]);
        }

        return $user;
    }
}

if (! function_exists('b2_token')) {
    /**
     * Issue a real Sanctum token for HTTP calls. Setting steppedUp arms the
     * server-side step-up window on the token (SECURITY.md 3).
     *
     * @return string plaintext bearer token
     */
    function b2_token(User $user, bool $steppedUp = false): string
    {
        // Reset the resolved auth guard so a second request in the same test
        // re-authenticates from the new bearer token (production resolves per
        // request; the test app reuses one container across requests).
        app('auth')->forgetGuards();

        $new = $user->createToken('b2-test', ['*']);

        if ($steppedUp) {
            $new->accessToken->forceFill(['stepped_up_until' => now()->addMinutes(5)])->save();
        }

        return $new->plainTextToken;
    }
}

if (! function_exists('b2_bind_tenant')) {
    function b2_bind_tenant(Estate $estate): void
    {
        app(TenantContext::class)->set($estate);
    }
}

if (! function_exists('b2_headers')) {
    /** @return array<string,string> */
    function b2_headers(Estate $estate, ?string $idempotencyKey = null): array
    {
        $headers = ['X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'];

        if ($idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return $headers;
    }
}
