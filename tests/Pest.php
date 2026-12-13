<?php

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;
use App\Modules\Core\Services\PasswordHasher;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// ---------------------------------------------------------------------------
// Shared B1 test helpers.
// ---------------------------------------------------------------------------

function testPlan(): Plan
{
    return Plan::firstOrCreate(
        ['slug' => 'test-plan'],
        ['name' => 'Test Plan', 'features' => ['wifi' => true, 'billing' => true]],
    );
}

function makeEstate(string $slug = 'estate-a'): Estate
{
    $estate = Estate::create([
        'slug' => $slug,
        'name' => ucfirst(str_replace('-', ' ', $slug)),
        'type' => 'high_rise',
        'plan_id' => testPlan()->id,
        'status' => 'active',
    ]);

    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($estate->id);
    foreach (['estate_admin', 'estate_manager', 'accountant', 'facility', 'security', 'resident', 'stayer'] as $role) {
        Role::findOrCreate($role, 'web');
    }

    return $estate;
}

/**
 * Strong password for auth fixtures, generated once per test process so no
 * credential is hard-coded in the suite. The prefix guarantees every character
 * class the strength rules ask for.
 */
function testPassword(): string
{
    static $password = null;

    return $password ??= 'Aa1-'.Str::password(20);
}

/** Synthetic E.164 phone number for fixtures, built at run time from an index. */
function testPhone(int $index): string
{
    return sprintf('+23480%08d', $index);
}

function makeUser(string $name = 'Test User', ?string $password = null): User
{
    $password ??= testPassword();

    $user = User::create([
        'name' => $name,
        'email' => Str::lower(Str::random(10)).'@test.dev',
        'password' => app(PasswordHasher::class)->make($password),
        'locale' => 'en',
    ]);

    // Verified by default so web (auth + verified) routes are reachable in tests.
    $user->forceFill(['email_verified_at' => now()])->save();

    return $user;
}

function memberOf(Estate $estate, string $role = 'resident', ?User $user = null): User
{
    $user ??= makeUser();
    $estate->members()->syncWithoutDetaching([$user->id => ['role' => $role, 'status' => 'active']]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($estate->id);
    $user->assignRole($role);

    return $user;
}

function makeHqAdmin(): User
{
    $user = makeUser('HQ Admin');
    app(PermissionRegistrar::class)->setPermissionsTeamId(0);
    Role::findOrCreate('hq_admin', 'web');
    $user->assignRole('hq_admin');

    return $user;
}

/**
 * @return array<string,string> Bearer header for a real (DB) token.
 *
 * Forgets resolved auth guards so the next test request re-resolves the user from
 * this token. Without it, the sanctum RequestGuard memoizes the first request's
 * user across sequential sub-requests in one test (a harness artifact; each real
 * HTTP request is isolated).
 */
function bearer(User $user, array $abilities = ['*']): array
{
    app('auth')->forgetGuards();
    $token = $user->createToken('test-device', $abilities)->plainTextToken;

    return ['Authorization' => 'Bearer '.$token];
}

/** Bind the tenant context to an estate for a unit/service test. */
function bindTenant(Estate $estate): void
{
    app(TenantContext::class)->set($estate);
    app(PermissionRegistrar::class)->setPermissionsTeamId($estate->id);
}
