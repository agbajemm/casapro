<?php

use App\Modules\AI\Database\Seeders\AiSeeder;
use App\Modules\AI\Models\AiAction;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Models\AiUsageDaily;
use App\Modules\Billing\Models\DunningMessage;
use Database\Seeders\DatabaseSeeder;

/* The module seeder produces demo data that renders with no API key. */

it('seeds AI conversations, metering, audit and dunning drafts', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(AiSeeder::class);

    expect(AiConversation::withoutEstateScope()->where('surface', 'concierge')->exists())->toBeTrue();
    expect(AiConversation::withoutEstateScope()->where('surface', 'manager_copilot')->exists())->toBeTrue();

    // Metering across several days with cache-hit and batch-share figures.
    expect(AiUsageDaily::withoutEstateScope()->count())->toBeGreaterThan(10);
    expect(AiUsageDaily::withoutEstateScope()->where('cache_read_tokens', '>', 0)->exists())->toBeTrue();
    expect(AiUsageDaily::withoutEstateScope()->where('batch_tokens', '>', 0)->exists())->toBeTrue();

    // Recorded tool-call audit row.
    expect(AiAction::withoutEstateScope()->where('tool_name', 'create_access_code')->exists())->toBeTrue();

    // Dunning drafts awaiting approval (source ai, status draft).
    expect(DunningMessage::withoutEstateScope()->where('source', 'ai')->where('status', 'draft')->count())->toBeGreaterThanOrEqual(2);
});
