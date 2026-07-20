<?php

/**
 * The isolation suite mandated by PLAYBOOK Section 4.7. Phase 0 proves the
 * mechanism (trait scoping, auto-fill, middleware membership gate); Q1 extends
 * this to 100 percent of API resources in Phase 5.
 */

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\MissingTenantException;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

function makeEstate(string $slug): Estate
{
    return Estate::create(['slug' => $slug, 'name' => ucfirst($slug), 'type' => 'gated_estate']);
}

function makeUnitFor(Estate $estate, string $label): Unit
{
    return Unit::withoutEstateScope()->create(['estate_id' => $estate->id, 'label' => $label]);
}

it('scopes tenant model queries to the bound estate', function () {
    $a = makeEstate('estate-a');
    $b = makeEstate('estate-b');

    makeUnitFor($a, 'A1');
    makeUnitFor($a, 'A2');
    makeUnitFor($b, 'B1');

    app(TenantContext::class)->set($a);

    expect(Unit::count())->toBe(2)
        ->and(Unit::pluck('label')->all())->toEqualCanonicalizing(['A1', 'A2']);

    app(TenantContext::class)->set($b);

    expect(Unit::pluck('label')->all())->toBe(['B1']);
});

it('auto-fills estate_id on create from the bound context', function () {
    $a = makeEstate('estate-a');
    app(TenantContext::class)->set($a);

    $unit = Unit::create(['label' => 'C1']);

    expect($unit->estate_id)->toBe($a->id);
});

it('refuses to create tenant rows with no bound estate', function () {
    Unit::create(['label' => 'orphan']);
})->throws(MissingTenantException::class);

it('exposes unscoped queries only through withoutEstateScope', function () {
    $a = makeEstate('estate-a');
    $b = makeEstate('estate-b');
    makeUnitFor($a, 'A1');
    makeUnitFor($b, 'B1');

    app(TenantContext::class)->set($a);

    expect(Unit::withoutEstateScope()->count())->toBe(2);
});

it('rejects API access to an estate the user does not belong to', function () {
    Route::middleware(['api', 'auth:sanctum', 'estate'])
        ->get('/api/test-tenancy', fn () => response()->json(['estate' => app(TenantContext::class)->id()]));

    $a = makeEstate('estate-a');
    $b = makeEstate('estate-b');

    $member = User::create(['name' => 'Member', 'email' => 'm@test.dev', 'password' => 'secretpass']);
    $a->members()->attach($member->id, ['role' => 'resident', 'status' => 'active']);

    Sanctum::actingAs($member);

    $this->getJson('/api/test-tenancy', ['X-Estate-Id' => (string) $b->id])
        ->assertForbidden();

    $this->getJson('/api/test-tenancy', ['X-Estate-Id' => (string) $a->id])
        ->assertOk()
        ->assertJson(['estate' => $a->id]);
});

it('lists only the estates a user belongs to via /api/v1/me/estates', function () {
    $a = makeEstate('estate-a');
    $b = makeEstate('estate-b');

    $user = User::create(['name' => 'U', 'email' => 'u@test.dev', 'password' => 'secretpass']);
    $a->members()->attach($user->id, ['role' => 'resident', 'status' => 'active']);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me/estates')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'estate-a');
});
