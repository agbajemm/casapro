<?php

/*
 * Shared helpers for the B3 (Access, Badge, WiFi) test suites. Guarded by
 * function_exists so multiple test files can require_once this safely. Builds on
 * the B1 tenancy primitives (units, occupancies, estate membership).
 */

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

if (! function_exists('b3_estate')) {
    function b3_estate(string $slug = 'b3-estate'): Estate
    {
        $plan = Plan::firstOrCreate(['slug' => 'b3-plan'], ['name' => 'B3 Plan', 'features' => ['wifi' => true], 'ai_daily_token_budget' => 0]);

        $estate = Estate::create([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'type' => 'high_rise',
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($estate->id);
        foreach (['estate_admin', 'estate_manager', 'accountant', 'facility', 'security', 'resident', 'stayer'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        return $estate;
    }
}

if (! function_exists('b3_unit')) {
    function b3_unit(Estate $estate, string $label = 'U1'): Unit
    {
        $building = Building::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Tower B3'],
            ['label' => 'B'],
        );

        return Unit::withoutEstateScope()->create([
            'estate_id' => $estate->id,
            'building_id' => $building->id,
            'label' => $label,
            'type' => '3br',
        ]);
    }
}

if (! function_exists('b3_member')) {
    /** Active estate member, optionally with an active occupancy on a unit. */
    function b3_member(Estate $estate, string $role = 'resident', ?Unit $unit = null, string $occupancyRole = 'tenant'): User
    {
        $user = User::create([
            'name' => ucfirst($role).' '.substr(md5(uniqid('', true)), 0, 5),
            'email' => $role.'-'.uniqid('', true).'@b3.test',
            'password' => 'secretpass123',
        ]);

        $estate->members()->attach($user->id, ['role' => $role, 'status' => 'active']);
        app(PermissionRegistrar::class)->setPermissionsTeamId($estate->id);
        $user->assignRole($role);

        if ($unit) {
            UnitOccupancy::withoutEstateScope()->create([
                'estate_id' => $estate->id,
                'unit_id' => $unit->id,
                'user_id' => $user->id,
                'role' => $occupancyRole,
                'status' => 'active',
                'starts_at' => now()->subMonths(2),
            ]);
        }

        return $user;
    }
}

if (! function_exists('b3_occupancy')) {
    function b3_occupancy(Estate $estate, Unit $unit, User $user, string $role = 'tenant'): UnitOccupancy
    {
        return UnitOccupancy::withoutEstateScope()->where('estate_id', $estate->id)
            ->where('unit_id', $unit->id)->where('user_id', $user->id)->firstOrFail();
    }
}

if (! function_exists('b3_token')) {
    /** @param array<int,string> $abilities */
    function b3_token(User $user, bool $steppedUp = false, array $abilities = ['*']): string
    {
        app('auth')->forgetGuards();
        $new = $user->createToken('b3-test', $abilities);
        if ($steppedUp) {
            $new->accessToken->forceFill(['stepped_up_until' => now()->addMinutes(5)])->save();
        }

        return $new->plainTextToken;
    }
}

if (! function_exists('b3_headers')) {
    /** @return array<string,string> */
    function b3_headers(Estate $estate, ?string $idempotencyKey = null): array
    {
        $headers = ['X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'];
        if ($idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return $headers;
    }
}

if (! function_exists('b3_bind_tenant')) {
    function b3_bind_tenant(Estate $estate): void
    {
        app(TenantContext::class)->set($estate);
        app(PermissionRegistrar::class)->setPermissionsTeamId($estate->id);
    }
}
