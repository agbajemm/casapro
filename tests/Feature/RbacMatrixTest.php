<?php

/**
 * Q1 Phase 5: the RBAC matrix (PLAYBOOK Section 12 standing bar, checklist item
 * 20). Every estate role class is exercised against management/staff endpoint
 * classes, and the stayer-OTP token boundary and HQ boundary are asserted. The
 * allowed/denied cells are taken from the per-module contract "allow" columns in
 * docs/api/*.md and reconciled against observed policy behaviour.
 *
 * Two tests in this file assert the CONTRACT and currently FAIL: they are the
 * proof artifacts for QA-001 and QA-002 (docs/qa/ISSUES.md). They must stay red
 * until the product code is fixed; QA does not modify product code to green them.
 */

use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/b5_helpers.php';

/** All nine role classes in the matrix. hq_admin is platform-global (tested separately). */
const RBAC_ESTATE_ROLES = [
    'estate_admin', 'estate_manager', 'accountant', 'facility',
    'security', 'resident', 'diaspora_owner', 'stayer',
];

/**
 * Management/staff GET endpoint classes and the estate roles the contract (and
 * reconciled policy before-hooks) authorize. Every other role must be denied 403.
 *
 * @return array<string, list<string>>
 */
function rbacManagementMatrix(): array
{
    return [
        'api/v1/audit-logs' => ['estate_admin', 'estate_manager'],
        'api/v1/wifi-credential-views' => ['estate_admin', 'estate_manager'],
        'api/v1/invitations' => ['estate_admin', 'estate_manager'],
        'api/v1/reports/entry-exit' => ['estate_admin', 'estate_manager'],
        'api/v1/console/deliveries' => ['estate_admin', 'estate_manager'],
        'api/v1/gate-logs' => ['estate_admin', 'estate_manager', 'security'],
        'api/v1/watchlist' => ['estate_admin', 'estate_manager', 'security'],
        'api/v1/gate/deliveries' => ['estate_admin', 'estate_manager', 'security'],
    ];
}

/** Build one active member per role, all roles registered on the estate team. */
function rbacSeedRoleUsers(\App\Modules\Core\Models\Estate $estate): array
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($estate->id);
    Role::findOrCreate('diaspora_owner', 'web'); // makeEstate omits this one

    $users = [];
    foreach (RBAC_ESTATE_ROLES as $role) {
        $users[$role] = memberOf($estate, $role);
    }

    return $users;
}

it('enforces the management endpoint RBAC matrix across every role class', function () {
    $estate = makeEstate('rbac-matrix');
    $users = rbacSeedRoleUsers($estate);

    $violations = [];

    foreach (rbacManagementMatrix() as $uri => $allowed) {
        foreach (RBAC_ESTATE_ROLES as $role) {
            $headers = array_merge(
                bearer($users[$role]),
                ['X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'],
            );
            $status = $this->getJson('/'.$uri, $headers)->getStatusCode();
            $shouldAllow = in_array($role, $allowed, true);

            if ($shouldAllow && $status === 403) {
                $violations[] = "$role wrongly DENIED on $uri (403)";
            }
            if (! $shouldAllow && $status !== 403) {
                $violations[] = "$role wrongly ALLOWED on $uri ($status, expected 403)";
            }
        }
    }

    expect($violations)->toBe([]);
});

it('rejects a non-hq estate_admin on HQ routes and admits hq_admin', function () {
    $estate = makeEstate('rbac-hq');
    $admin = memberOf($estate, 'estate_admin');

    $this->getJson('/api/v1/hq/estates', array_merge(bearer($admin), ['Accept' => 'application/json']))
        ->assertStatus(403);

    $hq = makeHqAdmin();
    $this->getJson('/api/v1/hq/estates', array_merge(bearer($hq), ['Accept' => 'application/json']))
        ->assertOk();
});

it('holds the stayer-OTP token boundary on the guarded surfaces (documents, access-codes, units)', function () {
    $estate = makeEstate('rbac-stayer');
    $unit = b2_unit($estate, 'ST-1');
    $stayer = b2_member($estate, 'stayer', $unit);
    $occupancy = UnitOccupancy::withoutEstateScope()->where('user_id', $stayer->id)->firstOrFail();

    $token = b5_stayer_token($stayer, $occupancy->id);
    $headers = ['Authorization' => 'Bearer '.$token, 'X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'];

    // /me (unrestricted self) works; scoped-out full-resident surfaces 403 at the ability layer.
    $this->getJson('/api/v1/me', $headers)->assertOk();
    $this->getJson('/api/v1/documents', $headers)->assertStatus(403);
    $this->getJson('/api/v1/access-codes', $headers)->assertStatus(403);
    $this->getJson('/api/v1/units', $headers)->assertStatus(403);
});

// ===========================================================================
// PROVEN DEFECTS. These assert the CONTRACT and fail against current product
// code. Do not "fix" by editing product code (QA remit). See docs/qa/ISSUES.md.
// ===========================================================================

it('DEFECT QA-001: GET /deletion-requests and anonymize must be estate_admin-only', function () {
    // Contract: docs/api/core.md -> DataSubjectPolicy@viewAny/@anonymize (admin).
    // Actual: DataSubjectController never calls authorize(); any member gets 200.
    $estate = makeEstate('rbac-delreq');
    $resident = memberOf($estate, 'resident');

    $headers = array_merge(
        bearer($resident),
        ['X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'],
    );

    // A non-admin member must NOT be able to list NDPR deletion requests.
    $this->getJson('/api/v1/deletion-requests', $headers)->assertStatus(403);
});

it('DEFECT QA-002: a restricted stayer-OTP token must 403 on /me/invoices and /ai/*', function () {
    // Contract: docs/api/CONVENTIONS.md "Stayer OTP token abilities (normative)":
    // "A stayer token therefore 403s on /documents, /access-codes, /me/invoices,
    //  WiFi reveal, and /ai/*." Actual: those route groups omit
    // EnsureTokenAbilities:full, so the restricted token reaches them (200).
    $estate = makeEstate('rbac-stayer-esc');
    $unit = b2_unit($estate, 'ST-2');
    $stayer = b2_member($estate, 'stayer', $unit);
    $occupancy = UnitOccupancy::withoutEstateScope()->where('user_id', $stayer->id)->firstOrFail();

    $token = b5_stayer_token($stayer, $occupancy->id);
    $headers = ['Authorization' => 'Bearer '.$token, 'X-Estate-Id' => (string) $estate->id, 'Accept' => 'application/json'];

    $this->getJson('/api/v1/me/invoices', $headers)->assertStatus(403);
    $this->getJson('/api/v1/ai/conversations', $headers)->assertStatus(403);
});
