<?php

use App\Modules\Billing\Models\BillingCycle;
use App\Modules\Billing\Models\BillingPlan;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\InvoiceGenerationService;

require_once __DIR__.'/../b2_helpers.php';

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate, 'U1', 120);
    b2_bind_tenant($this->estate);
});

it('generates per-sqm invoices with server-computed amounts', function () {
    $plan = BillingPlan::create(['estate_id' => $this->estate->id, 'name' => 'SC', 'basis' => 'per_sqm', 'unit_price' => 100000, 'active' => true]);
    $cycle = BillingCycle::create([
        'estate_id' => $this->estate->id, 'billing_plan_id' => $plan->id, 'label' => 'Q3',
        'frequency' => 'quarterly', 'period_start' => now(), 'period_end' => now()->addMonths(3),
        'due_on' => now()->addDays(30), 'status' => 'draft',
    ]);

    app(InvoiceGenerationService::class)->generate($cycle);

    $invoice = Invoice::where('unit_id', $this->unit->id)->first();
    // 120 sqm * 100000 kobo = 12,000,000 kobo, computed server-side.
    expect((int) $invoice->amount)->toBe(12_000_000)
        ->and((int) $invoice->balance)->toBe(12_000_000)
        ->and($invoice->items)->toHaveCount(1);
});

it('scopes GET /me/invoices to the caller own units and blocks cross-unit reads (IDOR)', function () {
    $owner = b2_member($this->estate, 'resident', $this->unit);
    $otherUnit = b2_unit($this->estate, 'U2');
    $stranger = b2_member($this->estate, 'resident', $otherUnit);

    $mine = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'status' => 'issued', 'amount' => 5000, 'balance' => 5000, 'due_at' => now()]);
    $theirs = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $otherUnit->id, 'status' => 'issued', 'amount' => 9000, 'balance' => 9000, 'due_at' => now()]);

    $this->withToken(b2_token($owner))
        ->getJson('/api/v1/me/invoices', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id);

    // The stranger cannot read the owner's invoice by id.
    $this->withToken(b2_token($stranger))
        ->getJson('/api/v1/invoices/'.$mine->id, b2_headers($this->estate))
        ->assertForbidden();
});

it('denies access to an estate the caller does not belong to (cross-tenant 403)', function () {
    $other = b2_estate('other-estate');
    $member = b2_member($this->estate, 'accountant');

    $this->withToken(b2_token($member))
        ->getJson('/api/v1/invoices', b2_headers($other))
        ->assertForbidden();
});

it('ignores a client-sent amount and prices checkout from the invoice balance', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $invoice = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'status' => 'issued', 'amount' => 7_500_000, 'balance' => 7_500_000, 'due_at' => now()]);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/checkout', [
            'invoice_id' => $invoice->id,
            'channel' => 'card',
            'amount' => 1, // tampered: must be ignored
        ], b2_headers($this->estate, 'idem-checkout-1'))
        ->assertCreated()
        ->assertJsonPath('data.amount', 7_500_000);
});
