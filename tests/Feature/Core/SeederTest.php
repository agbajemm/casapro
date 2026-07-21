<?php

use App\Modules\Core\Database\Seeders\AutomationSeeder;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Services\AuditVerifier;
use App\Modules\Identity\Database\Seeders\IdentitySeeder;
use App\Modules\Identity\Models\Invitation;
use App\Modules\Identity\Models\MoveFlow;
use App\Modules\Identity\Models\UnitOccupancy;
use Database\Seeders\DatabaseSeeder;

it('runs the B1 module seeders on top of the Phase 0 base and stays idempotent', function () {
    $this->seed(DatabaseSeeder::class);

    // Run twice to prove idempotency.
    foreach ([1, 2] as $_) {
        $this->seed(CoreSeeder::class);
        $this->seed(AutomationSeeder::class);
        $this->seed(IdentitySeeder::class);
    }

    // Stock automations present and toggled on.
    expect(AutomationRule::withoutEstateScope()->where('is_stock', true)->where('status', 'active')->count())
        ->toBeGreaterThanOrEqual(4);

    // History: a closed occupancy exists and invitations span states.
    expect(UnitOccupancy::withoutEstateScope()->where('status', 'closed')->count())->toBeGreaterThanOrEqual(1)
        ->and(Invitation::withoutEstateScope()->where('status', 'pending')->count())->toBeGreaterThanOrEqual(1)
        ->and(Invitation::withoutEstateScope()->where('status', 'revoked')->count())->toBeGreaterThanOrEqual(1)
        ->and(MoveFlow::withoutEstateScope()->where('status', 'in_progress')->count())->toBeGreaterThanOrEqual(1);

    // The seeded audit chain is valid.
    expect(AuditLog::count())->toBeGreaterThanOrEqual(2)
        ->and(app(AuditVerifier::class)->verify()['ok'])->toBeTrue();
});
