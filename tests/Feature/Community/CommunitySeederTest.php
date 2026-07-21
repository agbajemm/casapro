<?php

use App\Modules\Community\Database\Seeders\CommunitySeeder;
use App\Modules\Community\Models\Broadcast;
use App\Modules\Community\Models\BroadcastDelivery;
use App\Modules\Community\Models\Document;
use App\Modules\Community\Models\MarketplaceListing;
use App\Modules\Community\Models\Poll;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: the CommunitySeeder is idempotent and no-ops without an estate.
 */

it('Community seeder no-ops safely when no estate exists', function () {
    (new CommunitySeeder)->run();

    expect(Broadcast::withoutEstateScope()->count())->toBe(0);
});

it('Community seeder is idempotent and seeds the full demo set', function () {
    $estate = b2_estate('community-seed-estate');
    b2_bind_tenant($estate);

    (new CommunitySeeder)->run();
    (new CommunitySeeder)->run(); // second run must not duplicate

    expect(Broadcast::query()->where('status', 'sent')->count())->toBe(1)
        ->and(BroadcastDelivery::query()->count())->toBeGreaterThan(0)
        ->and(Poll::query()->where('status', 'open')->count())->toBe(1)
        ->and(Poll::query()->where('status', 'certified')->count())->toBe(1)
        ->and(MarketplaceListing::query()->where('reports_count', '>', 0)->count())->toBe(1)
        ->and(Document::query()->where('scope', 'estate')->count())->toBe(1)
        ->and(Document::query()->where('scope', 'unit')->count())->toBe(1);
});
