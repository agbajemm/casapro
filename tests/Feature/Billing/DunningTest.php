<?php

use App\Modules\Billing\Models\DunningMessage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Models\AuditLog;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Dunning approval flow (billing.md, SECURITY.md 3, SEC-P2-08): step-up for tone
 * levels 3 to 5, and a row-locked send that a replay cannot double-fire.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    $this->manager = b2_member($this->estate, 'estate_manager');
    b2_bind_tenant($this->estate);
    $this->invoice = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'status' => 'overdue', 'amount' => 15_000_000, 'balance' => 15_000_000, 'due_at' => now()->subMonth()]);
});

function b2_draft(int $estateId, int $invoiceId, int $tone): DunningMessage
{
    return DunningMessage::create([
        'estate_id' => $estateId, 'invoice_id' => $invoiceId, 'tone_level' => $tone,
        'channel' => 'email', 'subject' => 'Reminder', 'body' => 'Please settle.', 'status' => 'draft', 'source' => 'system',
    ]);
}

it('requires step-up to approve a tone level 4 draft (403 fields.step_up)', function () {
    $draft = b2_draft($this->estate->id, $this->invoice->id, 4);

    $this->withToken(b2_token($this->manager, steppedUp: false))
        ->postJson('/api/v1/dunning/'.$draft->id.'/approve', [], b2_headers($this->estate))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    expect(DunningMessage::find($draft->id)->status)->toBe('draft');
});

it('approves a tone level 4 draft with a fresh step-up window', function () {
    $draft = b2_draft($this->estate->id, $this->invoice->id, 4);

    $this->withToken(b2_token($this->manager, steppedUp: true))
        ->postJson('/api/v1/dunning/'.$draft->id.'/approve', [], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');
});

it('approves a tone level 1 draft without step-up (auto-tier)', function () {
    $draft = b2_draft($this->estate->id, $this->invoice->id, 1);

    $this->withToken(b2_token($this->manager, steppedUp: false))
        ->postJson('/api/v1/dunning/'.$draft->id.'/approve', [], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');
});

it('advances approved to sent once under a row lock; a replayed send is 409 (SEC-P2-08)', function () {
    $draft = b2_draft($this->estate->id, $this->invoice->id, 2);
    $draft->forceFill(['status' => 'approved', 'approved_by' => $this->manager->id, 'approved_at' => now()])->save();

    $this->withToken(b2_token($this->manager))
        ->postJson('/api/v1/dunning/'.$draft->id.'/send', [], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'sent');

    // Replay: already sent, must be a 409 conflict, never a double-send.
    $this->withToken(b2_token($this->manager))
        ->postJson('/api/v1/dunning/'.$draft->id.'/send', [], b2_headers($this->estate))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    expect(AuditLog::where('action', 'dunning.sent')->count())->toBe(1);
});
