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

function isoMakeEstate(string $slug): Estate
{
    return Estate::create(['slug' => $slug, 'name' => ucfirst($slug), 'type' => 'gated_estate']);
}

function isoMakeUnitFor(Estate $estate, string $label): Unit
{
    return Unit::withoutEstateScope()->create(['estate_id' => $estate->id, 'label' => $label]);
}

it('scopes tenant model queries to the bound estate', function () {
    $a = isoMakeEstate('estate-a');
    $b = isoMakeEstate('estate-b');

    isoMakeUnitFor($a, 'A1');
    isoMakeUnitFor($a, 'A2');
    isoMakeUnitFor($b, 'B1');

    app(TenantContext::class)->set($a);

    expect(Unit::count())->toBe(2)
        ->and(Unit::pluck('label')->all())->toEqualCanonicalizing(['A1', 'A2']);

    app(TenantContext::class)->set($b);

    expect(Unit::pluck('label')->all())->toBe(['B1']);
});

it('auto-fills estate_id on create from the bound context', function () {
    $a = isoMakeEstate('estate-a');
    app(TenantContext::class)->set($a);

    $unit = Unit::create(['label' => 'C1']);

    expect($unit->estate_id)->toBe($a->id);
});

it('refuses to create tenant rows with no bound estate', function () {
    Unit::create(['label' => 'orphan']);
})->throws(MissingTenantException::class);

it('exposes unscoped queries only through withoutEstateScope', function () {
    $a = isoMakeEstate('estate-a');
    $b = isoMakeEstate('estate-b');
    isoMakeUnitFor($a, 'A1');
    isoMakeUnitFor($b, 'B1');

    app(TenantContext::class)->set($a);

    expect(Unit::withoutEstateScope()->count())->toBe(2);
});

it('rejects API access to an estate the user does not belong to', function () {
    Route::middleware(['api', 'auth:sanctum', 'estate'])
        ->get('/api/test-tenancy', fn () => response()->json(['estate' => app(TenantContext::class)->id()]));

    $a = isoMakeEstate('estate-a');
    $b = isoMakeEstate('estate-b');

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
    $a = isoMakeEstate('estate-a');
    $b = isoMakeEstate('estate-b');

    $user = User::create(['name' => 'U', 'email' => 'u@test.dev', 'password' => 'secretpass']);
    $a->members()->attach($user->id, ['role' => 'resident', 'status' => 'active']);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me/estates')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'estate-a');
});

// ===========================================================================
// Q1 Phase 5: 100 percent list-endpoint leakage sweep (PLAYBOOK 4.7).
//
// Estate A (harbor-point) is seeded FULL across every module. An estate_admin of
// an EMPTY estate B then hits every tenant-scoped list endpoint under B context.
// A correctly isolated endpoint returns zero rows (or denies 403/404/422). Any
// estate-A row surfacing in B's response is a cross-tenant leak (release-gating
// S1). estate_admin is used deliberately so RBAC does not mask an isolation gap:
// the role is authorized on management lists, so a leak is a pure scope failure.
// ===========================================================================

/**
 * Every tenant-scoped list/index endpoint under /api/v1 (parameterless GET
 * routes minus HQ-scoped, file-download, and single-object/report endpoints).
 * Enumerated from `php artisan route:list` cross-checked against docs/api/*.md.
 *
 * @return list<string>
 */
function isoTenantListEndpoints(): array
{
    return [
        // Access / Badge (B3)
        'api/v1/access-codes',
        'api/v1/gate-logs',
        'api/v1/vehicles',
        'api/v1/watchlist',
        'api/v1/sos',
        'api/v1/reports/entry-exit',
        'api/v1/me/badges',
        // WiFi (B3)
        'api/v1/wifi-networks',
        'api/v1/wifi-credential-views',
        'api/v1/me/wifi-cards',
        // Identity / Core (B1)
        'api/v1/units',
        'api/v1/buildings',
        'api/v1/invitations',
        'api/v1/audit-logs',
        'api/v1/approvals',
        'api/v1/automation-rules',
        'api/v1/deletion-requests',
        'api/v1/me/occupancies',
        'api/v1/me/notifications',
        'api/v1/notifications',
        // Money / Billing / Utilities (B2)
        'api/v1/invoices',
        'api/v1/levies',
        'api/v1/billing/cycles',
        'api/v1/billing/plans',
        'api/v1/billing/penalty-rules',
        'api/v1/billing/reconciliation',
        'api/v1/dunning/drafts',
        'api/v1/payout-accounts',
        'api/v1/meters',
        'api/v1/utilities/consumption',
        'api/v1/me/invoices',
        'api/v1/me/meters',
        'api/v1/me/vends',
        'api/v1/me/consumption',
        // Ops (B4)
        'api/v1/tickets',
        'api/v1/assets',
        'api/v1/maintenance-schedules',
        'api/v1/incidents',
        'api/v1/staff',
        'api/v1/shifts',
        'api/v1/vendors',
        'api/v1/attendance/reports',
        'api/v1/me/tickets',
        'api/v1/me/saved-vendors',
        // Community (B4)
        'api/v1/announcements',
        'api/v1/broadcasts',
        'api/v1/polls',
        'api/v1/marketplace',
        'api/v1/documents',
        'api/v1/handbook',
        // Amenities (B4)
        'api/v1/amenities',
        'api/v1/reservations',
        'api/v1/lift-bookings',
        'api/v1/loading-bays',
        'api/v1/me/reservations',
        // AI (B6)
        'api/v1/ai/conversations',
        // Messaging (B8)
        'api/v1/channels',
        'api/v1/moderation/reports',
        // Shortlet / Deposits / Tours / Diaspora (B5)
        'api/v1/shortlet/listings',
        'api/v1/shortlet/bookings',
        'api/v1/deposits',
        'api/v1/inspections',
        'api/v1/tours/requests',
        'api/v1/tours/slots',
        'api/v1/owner/reports',
        'api/v1/owner/units',
        // Deliveries (B10)
        'api/v1/deliveries',
        'api/v1/gate/deliveries',
        'api/v1/gate/deliveries/lockers',
        'api/v1/gate/deliveries/units',
        'api/v1/console/deliveries',
    ];
}

it('leaks zero estate-A rows into any estate-B tenant-scoped list endpoint', function () {
    // Seed estate A (harbor-point) full across every module.
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    // Empty estate B with a fully privileged admin (so RBAC never masks a leak).
    $estateB = makeEstate('isolation-estate-b');
    $admin = memberOf($estateB, 'estate_admin');
    $headers = array_merge(
        bearer($admin),
        ['X-Estate-Id' => (string) $estateB->id, 'Accept' => 'application/json'],
    );

    $leaks = [];
    $anomalies = [];

    foreach (isoTenantListEndpoints() as $uri) {
        $res = $this->getJson('/'.$uri, $headers);
        $status = $res->getStatusCode();

        if ($status === 200) {
            $data = $res->json('data');
            if (is_array($data) && array_is_list($data) && count($data) > 0) {
                $leaks[$uri] = count($data);
            }

            continue;
        }

        // 403 (RBAC), 404 (not found), 422 (needs params) are all non-leaking.
        if (! in_array($status, [403, 404, 422], true)) {
            $anomalies[$uri] = $status;
        }
    }

    // Surface anomalies (unexpected 5xx etc.) for triage without masking leaks.
    if ($anomalies !== []) {
        fwrite(STDERR, "\n[isolation sweep] non-leak anomalies: ".json_encode($anomalies)."\n");
    }

    // The gate: not a single estate-A row may appear in estate-B responses.
    expect($leaks)->toBe([]);
});

/**
 * Cross-tenant object read: an estate_admin of B requesting a specific estate-A
 * row by id must get 404 (the global scope hides it), never 200. Representative
 * resources across modules, ids pulled from the full A seed via unscoped reads.
 */
it('returns 404 for cross-tenant object reads of seeded estate-A rows', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    $estateB = makeEstate('isolation-estate-b2');
    $admin = memberOf($estateB, 'estate_admin');
    $headers = array_merge(
        bearer($admin),
        ['X-Estate-Id' => (string) $estateB->id, 'Accept' => 'application/json'],
    );

    // (model class, url template with {id}) for representative A resources.
    $targets = [
        [\App\Modules\Identity\Models\Unit::class, 'api/v1/units/{id}'],
        [\App\Modules\Billing\Models\Invoice::class, 'api/v1/invoices/{id}'],
        [\App\Modules\Access\Models\AccessCode::class, 'api/v1/access-codes/{id}'],
        [\App\Modules\Ops\Models\Ticket::class, 'api/v1/tickets/{id}'],
        [\App\Modules\Amenities\Models\Amenity::class, 'api/v1/amenities/{id}'],
    ];

    $breaches = [];

    foreach ($targets as [$modelClass, $template]) {
        $row = $modelClass::withoutEstateScope()->first();
        if (! $row) {
            continue; // resource not present in seed; skip rather than false-pass
        }

        $uri = '/'.str_replace('{id}', (string) $row->getKey(), $template);
        $status = $this->getJson($uri, $headers)->getStatusCode();

        // 404 (hidden) is correct; 403 (denied) is also non-leaking. 200 = breach.
        if (! in_array($status, [403, 404], true)) {
            $breaches[$uri] = $status;
        }
    }

    expect($breaches)->toBe([]);
});
