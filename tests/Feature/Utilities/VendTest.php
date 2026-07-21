<?php

use App\Modules\Billing\Services\WalletService;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\VendTransaction;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Prepaid vending (utilities.md, checklist item 14): server-priced, IDEMPOTENT,
 * on the wallet money rails; insufficient balance is 402; cross-unit is 403.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    $this->resident = b2_member($this->estate, 'resident', $this->unit);
    b2_bind_tenant($this->estate);

    $this->meter = Meter::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'type' => 'power',
        'meter_number' => 'PWR-1', 'status' => 'active', 'tariff_kobo' => 23800, 'balance' => 0, 'low_balance_kobo' => 100000,
    ]);

    // Fund the unit wallet so a wallet-channel vend can succeed.
    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    app(WalletService::class)->credit($wallet, 10_000_000, 'test:funding');
});

it('vends from the wallet, returns a token, and debits the double-entry ledger', function () {
    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/vend', ['amount' => 5_000_000, 'channel' => 'wallet'], b2_headers($this->estate, 'vend-key-1'))
        ->assertCreated()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.amount', 5_000_000);

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    expect((int) $wallet->balance)->toBe(5_000_000) // 10M funded - 5M vended
        ->and((int) Meter::find($this->meter->id)->balance)->toBe(5_000_000);
});

it('is idempotent: a replayed vend key returns the original and vends once', function () {
    $key = 'vend-key-idem';

    $first = $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/vend', ['amount' => 2_000_000, 'channel' => 'wallet'], b2_headers($this->estate, $key))
        ->assertCreated();

    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/vend', ['amount' => 2_000_000, 'channel' => 'wallet'], b2_headers($this->estate, $key))
        ->assertCreated()
        ->assertJsonPath('meta.idempotent_replay', true);

    expect(VendTransaction::count())->toBe(1);
});

it('rejects a wallet vend that exceeds available balance with 402', function () {
    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/vend', ['amount' => 50_000_000, 'channel' => 'wallet'], b2_headers($this->estate, 'vend-key-broke'))
        ->assertStatus(402)
        ->assertJsonPath('error.code', 'payment_failed');

    expect(VendTransaction::count())->toBe(0);
});

it('forbids vending on a meter the caller does not occupy (cross-unit 403)', function () {
    $otherUnit = b2_unit($this->estate, 'U2');
    $otherMeter = Meter::create(['estate_id' => $this->estate->id, 'unit_id' => $otherUnit->id, 'type' => 'power', 'meter_number' => 'PWR-2', 'status' => 'active', 'tariff_kobo' => 1, 'balance' => 0, 'low_balance_kobo' => 0]);

    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/meters/'.$otherMeter->id.'/vend', ['amount' => 1000, 'channel' => 'wallet'], b2_headers($this->estate, 'vend-key-cross'))
        ->assertForbidden();
});
