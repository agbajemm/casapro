<?php

use App\Modules\AI\Models\AiAction;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Services\ConversationEngine;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

// --- shared AI test helpers (guarded so repeats across files are safe) --------
if (! function_exists('aiEnable')) {
    function aiEnable(): void
    {
        config()->set('ai.key', 'test-key');
        config()->set('ai.batch.enabled', false); // exercise the spaced-sync fallback
    }
}
if (! function_exists('aiFakeTransport')) {
    function aiFakeTransport(): \App\Modules\AI\Support\FakeMessagesTransport
    {
        $fake = new \App\Modules\AI\Support\FakeMessagesTransport;
        app()->instance(\App\Modules\AI\Support\MessagesTransport::class, $fake);

        return $fake;
    }
}
if (! function_exists('aiResidentWithUnit')) {
    /** @return array{0:\App\Models\User,1:int} */
    function aiResidentWithUnit($estate, string $role = 'resident'): array
    {
        $user = memberOf($estate, $role);
        bindTenant($estate);
        $building = Building::withoutEstateScope()->create(['estate_id' => $estate->id, 'name' => 'Tower T', 'label' => 'T']);
        $unit = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => 'T1']);
        UnitOccupancy::create([
            'estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $user->id,
            'role' => 'owner', 'starts_at' => now()->subMonth(), 'status' => 'active',
        ]);

        return [$user, (int) $unit->id];
    }
}
// -----------------------------------------------------------------------------

it('runs the concierge tool loop and emits delta, tool and done frames', function () {
    aiEnable();
    $fake = aiFakeTransport();

    $estate = makeEstate();
    [$user] = aiResidentWithUnit($estate);

    $conv = AiConversation::create(['estate_id' => $estate->id, 'user_id' => $user->id, 'surface' => 'concierge', 'status' => 'active']);

    $fake->queueToolUse('get_my_balance', [], 'Let me check that.')
        ->queueText('You are fully paid. Nothing is due.');

    $events = [];
    $emit = function (string $e, array $d) use (&$events) {
        $events[] = [$e, $d];
    };

    $assistant = app(ConversationEngine::class)->respond($conv, 'What is my balance?', $user, $emit);

    $names = array_map(fn ($e) => $e[0], $events);
    expect($names)->toContain('delta')->toContain('tool')->toContain('done');

    $toolFrames = array_values(array_filter($events, fn ($e) => $e[0] === 'tool'));
    expect($toolFrames[0][1])->toMatchArray(['name' => 'get_my_balance', 'status' => 'running']);
    expect($toolFrames[1][1])->toMatchArray(['name' => 'get_my_balance', 'status' => 'done']);

    // Assistant turn persisted with only client-visible tool name + status.
    expect($assistant->role)->toBe('assistant');
    expect($assistant->tools)->toEqual([['name' => 'get_my_balance', 'status' => 'done']]);

    // Server-side audit row written (never client-visible).
    expect(AiAction::where('tool_name', 'get_my_balance')->where('status', 'done')->count())->toBe(1);
});

it('returns a deep link for a money-moving intent instead of charging', function () {
    aiEnable();
    $fake = aiFakeTransport();

    // Bind a balance seam that returns an amount owed and a payment deep link.
    app()->bind(\App\Modules\AI\Contracts\BillingBalances::class, fn () => new class implements \App\Modules\AI\Contracts\BillingBalances
    {
        public function balanceForCaller($caller, int $estateId): array
        {
            return ['balance_kobo' => 12000000, 'currency' => 'NGN', 'oldest_due_invoice_ref' => 'INV-8841', 'pay_deep_link' => '/billing/invoices/8841/pay'];
        }
    });

    $estate = makeEstate();
    [$user] = aiResidentWithUnit($estate);
    $conv = AiConversation::create(['estate_id' => $estate->id, 'user_id' => $user->id, 'surface' => 'concierge', 'status' => 'active']);

    $fake->queueToolUse('get_my_balance', [])->queueText('You owe 120,000 naira. I can take you to payment.');

    $done = null;
    app(ConversationEngine::class)->respond($conv, 'Can I pay my service charge?', $user, function ($e, $d) use (&$done) {
        if ($e === 'done') {
            $done = $d;
        }
    });

    expect($done['deep_link'])->toBe('/billing/invoices/8841/pay');
});
