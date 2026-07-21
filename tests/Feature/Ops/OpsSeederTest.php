<?php

use App\Modules\Ops\Database\Seeders\OpsSeeder;
use App\Modules\Ops\Models\Asset;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Ops\Models\Vendor;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M6 Operations: the OpsSeeder is idempotent and no-ops without an estate.
 */

it('Ops seeder no-ops safely when no estate exists', function () {
    (new OpsSeeder)->run();

    expect(Ticket::withoutEstateScope()->count())->toBe(0);
});

it('Ops seeder is idempotent and seeds a breaching ticket and expiring vendor doc', function () {
    $estate = b2_estate('ops-seed-estate');
    b2_bind_tenant($estate);

    (new OpsSeeder)->run();
    (new OpsSeeder)->run(); // second run must not duplicate

    expect(Ticket::query()->count())->toBe(3)
        ->and(Ticket::query()->where('breached', true)->count())->toBe(1)
        ->and(Asset::query()->count())->toBe(1)
        ->and(Vendor::query()->where('doc_status', 'expiring')->count())->toBe(1);
});
