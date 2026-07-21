<?php

use App\Modules\Deposits\Models\Deposit;

require_once __DIR__.'/../b5_helpers.php';

beforeEach(function () {
    $this->estate = b2_estate('b5-dep-estate');
    $this->unit = b2_unit($this->estate, '7B', 90);
    b2_bind_tenant($this->estate);
    $this->manager = b2_member($this->estate, 'estate_manager');
    $this->owner = b5_owner($this->estate, $this->unit);
    $this->occupancy = \App\Modules\Identity\Models\UnitOccupancy::withoutEstateScope()
        ->where('user_id', $this->owner->id)->where('unit_id', $this->unit->id)->first();
});

function openHeldDeposit($test): int
{
    $res = $test->withToken(b2_token($test->manager))
        ->postJson('/api/v1/deposits', [
            'occupancy_id' => $test->occupancy->id, 'required_kobo' => 15_000_000,
        ], b2_headers($test->estate))->assertCreated();
    $id = $res->json('data.id');

    $test->withToken(b2_token($test->manager))
        ->postJson("/api/v1/deposits/{$id}/collect", ['method' => 'rails'], b2_headers($test->estate, 'idem-col-'.$id))
        ->assertOk();
    $test->withToken(b2_token($test->manager))
        ->postJson("/api/v1/deposits/{$id}/hold", [], b2_headers($test->estate))->assertOk();

    return $id;
}

it('collects, holds, deducts, and refunds a Deposits ledger keeping the invariant', function () {
    $id = openHeldDeposit($this);
    $token = b5_upload_token($this->manager, $this->estate, 'inspection');

    // Deduction with evidence.
    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/deposits/{$id}/deductions", [
            'reason' => 'Broken glass table', 'amount_kobo' => 4_500_000,
            'evidence_upload_tokens' => [$token],
        ], b2_headers($this->estate, 'idem-ded-'.$id))
        ->assertCreated()
        ->assertJsonPath('meta.deposit.deducted_kobo', 4_500_000)
        ->assertJsonPath('meta.deposit.refundable_kobo', 10_500_000);

    // Refund the balance, step-up armed; amount recomputed server-side.
    $this->withToken(b2_token($this->manager, steppedUp: true))
        ->postJson("/api/v1/deposits/{$id}/refund", ['method' => 'transfer'], b2_headers($this->estate, 'idem-ref-'.$id))
        ->assertOk()
        ->assertJsonPath('data.status', 'refunded')
        ->assertJsonPath('data.amount_kobo', 10_500_000);

    // Invariant: collected = held = deducted + refunded + balance, no negative holds.
    $d = Deposit::withoutEstateScope()->find($id);
    expect((int) $d->held_kobo)->toBe(15_000_000)
        ->and((int) $d->deducted_kobo + (int) $d->refunded_kobo + $d->refundableKobo())->toBe((int) $d->held_kobo)
        ->and($d->refundableKobo())->toBe(0);
});

it('serves an identical both-sides Deposits statement', function () {
    $id = openHeldDeposit($this);

    $this->withToken(b2_token($this->manager))
        ->getJson("/api/v1/deposits/{$id}/statement", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.sides.estate_view', true)
        ->assertJsonPath('data.sides.resident_view', true)
        ->assertJsonPath('data.held_kobo', 15_000_000);
});

it('rejects a Deposits deduction with no evidence (abuse, 422)', function () {
    $id = openHeldDeposit($this);

    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/deposits/{$id}/deductions", [
            'reason' => 'No proof', 'amount_kobo' => 1_000_000, 'evidence_upload_tokens' => [],
        ], b2_headers($this->estate, 'idem-noev-'.$id))
        ->assertStatus(422);
});

it('blocks a Deposits refund without step-up (abuse, 403 step_up)', function () {
    $id = openHeldDeposit($this);

    $this->withToken(b2_token($this->manager)) // not stepped up
        ->postJson("/api/v1/deposits/{$id}/refund", ['method' => 'manual', 'note' => 'cash'], b2_headers($this->estate, 'idem-nostep-'.$id))
        ->assertForbidden()
        ->assertJsonPath('error.fields.step_up', 'required');
});

it('403s cross-tenant Deposits access', function () {
    $other = b2_estate('other-dep-estate');

    $this->withToken(b2_token($this->manager))
        ->getJson('/api/v1/deposits', b2_headers($other))
        ->assertForbidden();
});
