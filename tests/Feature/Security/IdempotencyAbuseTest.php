<?php

use App\Modules\Access\Models\AccessCode;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Payments\Models\Payment;

require_once __DIR__.'/../b2_helpers.php';
require_once __DIR__.'/../b3_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 4 (SECURITY.md 8).
 *
 * Replaying an Idempotency-Key on a money or access-credential mutation returns
 * the original response (meta.idempotent_replay: true), never double-executes; a
 * same-key different-body request is a 409, never a second execution.
 */

// ---------------------------------------------------------------------------
// Money mutation: checkout.
// ---------------------------------------------------------------------------

it('replaying a checkout key returns the original and charges once (money)', function () {
    $estate = b2_estate();
    $unit = b2_unit($estate);
    $resident = b2_member($estate, 'resident', $unit);
    b2_bind_tenant($estate);
    $invoice = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'issued', 'amount' => 7_000_000, 'balance' => 7_000_000, 'due_at' => now()]);

    $key = 'idem-money-'.uniqid();
    $first = $this->withToken(b2_token($resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $invoice->id, 'channel' => 'card'], b2_headers($estate, $key))
        ->assertCreated();

    $replay = $this->withToken(b2_token($resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $invoice->id, 'channel' => 'card'], b2_headers($estate, $key))
        ->assertCreated()
        ->assertJsonPath('meta.idempotent_replay', true);

    expect($replay->json('data.payment_id'))->toBe($first->json('data.payment_id'))
        ->and(Payment::count())->toBe(1);
});

it('a same-key different-body checkout is a 409, never a second execution', function () {
    $estate = b2_estate();
    $unit = b2_unit($estate);
    $resident = b2_member($estate, 'resident', $unit);
    b2_bind_tenant($estate);
    $a = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'issued', 'amount' => 7_000_000, 'balance' => 7_000_000, 'due_at' => now()]);
    $b = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'issued', 'amount' => 3_000_000, 'balance' => 3_000_000, 'due_at' => now()]);

    $key = 'idem-conflict-'.uniqid();
    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $a->id, 'channel' => 'card'], b2_headers($estate, $key))
        ->assertCreated();

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $b->id, 'channel' => 'card'], b2_headers($estate, $key))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'idempotency_replay');

    expect(Payment::count())->toBe(1);
});

// ---------------------------------------------------------------------------
// Access-credential mutation: access-code mint (SECURITY.md 8: all access
// credential mutations are IDEMPOTENT).
// ---------------------------------------------------------------------------

it('replaying an access-code mint key mints exactly one code (access credential)', function () {
    $estate = b3_estate();
    $unit = b3_unit($estate, 'AC1');
    $resident = b3_member($estate, 'resident', $unit);
    b3_bind_tenant($estate);

    $key = 'idem-code-'.uniqid();
    $body = ['purpose' => 'visitor', 'type' => 'single', 'visitor_name' => 'Guest', 'valid_from' => now()->toIso8601String(), 'valid_to' => now()->addHours(6)->toIso8601String()];

    $first = $this->withToken(b3_token($resident))
        ->postJson('/api/v1/access-codes', $body, b3_headers($estate, $key))
        ->assertCreated();

    $replay = $this->withToken(b3_token($resident))
        ->postJson('/api/v1/access-codes', $body, b3_headers($estate, $key))
        ->assertCreated()
        ->assertJsonPath('meta.idempotent_replay', true);

    expect((int) AccessCode::withoutEstateScope()->count())->toBe(1)
        ->and($replay->json('data.access_code.id') ?? $replay->json('data.id'))
        ->toBe($first->json('data.access_code.id') ?? $first->json('data.id'));
});

it('a malformed Idempotency-Key is rejected with 422 (money)', function () {
    $estate = b2_estate();
    $unit = b2_unit($estate);
    $resident = b2_member($estate, 'resident', $unit);
    b2_bind_tenant($estate);
    $invoice = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'issued', 'amount' => 1_000_000, 'balance' => 1_000_000, 'due_at' => now()]);

    // Too short / illegal characters (spec: [A-Za-z0-9-]{8,64}).
    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $invoice->id, 'channel' => 'card'], b2_headers($estate, 'bad key!'))
        ->assertStatus(422);
});
