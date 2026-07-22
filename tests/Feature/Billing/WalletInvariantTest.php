<?php

use App\Modules\Billing\Models\WalletEntry;
use App\Modules\Billing\Services\WalletService;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Wallet double-entry invariants (SECURITY.md 9, B2 DoD). Property tests over
 * random operation sequences prove: sum of entries equals balance, and holds are
 * never negative.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    b2_bind_tenant($this->estate);
    $this->wallets = app(WalletService::class);
});

it('keeps sum of credit and debit entries equal to the wallet balance across random sequences', function () {
    $wallet = $this->wallets->forUnit($this->estate->id, $this->unit->id);

    mt_srand(20260721);
    for ($i = 0; $i < 200; $i++) {
        $amount = mt_rand(1, 5_000_000);
        if (mt_rand(0, 1) === 0) {
            $this->wallets->credit($wallet, $amount, 'test:credit:'.$i);
        } else {
            $this->wallets->debit($wallet, $amount, 'test:debit:'.$i);
        }
    }

    $wallet->refresh();

    // Invariant 1: ledger sum equals the cached balance.
    expect($this->wallets->ledgerBalance($wallet))->toBe((int) $wallet->balance);

    // The running balance_after on the last entry equals the balance too.
    $last = WalletEntry::where('wallet_id', $wallet->id)->orderByDesc('id')->first();
    expect((int) $last->balance_after)->toBe((int) $wallet->balance);
});

it('never allows a negative hold and keeps hold equal to the hold ledger', function () {
    $wallet = $this->wallets->forUnit($this->estate->id, $this->unit->id);

    mt_srand(7);
    for ($i = 0; $i < 200; $i++) {
        $amount = mt_rand(1, 1_000_000);
        $releasing = mt_rand(0, 1) === 1 && (int) $wallet->hold >= $amount;

        if ($releasing) {
            $this->wallets->release($wallet, $amount, 'test:release:'.$i);
        } else {
            $this->wallets->hold($wallet, $amount, 'test:hold:'.$i);
        }

        // Invariant 2: hold is never negative at any step.
        expect((int) $wallet->hold)->toBeGreaterThanOrEqual(0);
    }

    $wallet->refresh();
    expect($this->wallets->ledgerHold($wallet))->toBe((int) $wallet->hold)
        ->and((int) $wallet->hold)->toBeGreaterThanOrEqual(0);
});

it('rejects a release that would drive the hold negative (no negative holds law)', function () {
    $wallet = $this->wallets->forUnit($this->estate->id, $this->unit->id);
    $this->wallets->hold($wallet, 1000, 'test:hold');

    expect(fn () => $this->wallets->release($wallet, 5000, 'test:over-release'))
        ->toThrow(RuntimeException::class);

    $wallet->refresh();
    expect((int) $wallet->hold)->toBe(1000);
});

it('rejects a non-positive entry amount (money is positive kobo magnitude)', function () {
    $wallet = $this->wallets->forUnit($this->estate->id, $this->unit->id);

    expect(fn () => $this->wallets->credit($wallet, 0, 'test:zero'))
        ->toThrow(InvalidArgumentException::class);
});

/*
 * Kobo-integer integrity (CONVENTIONS.md "Money is integer kobo everywhere";
 * B2 checklist 2). Every module that moves money (billing, deposits, amenity
 * payments, shortlet levy, vending) posts through the wallet ledger, so proving
 * the ledger never stores or derives a fractional kobo covers them all. A
 * randomized operation sequence must leave every persisted money column a whole
 * integer, with the running balance_after chain internally consistent (no float
 * drift, no rounding creep) and equal to the cached balance.
 */
it('keeps every persisted wallet money value an exact integer kobo across random sequences', function () {
    $wallet = $this->wallets->forUnit($this->estate->id, $this->unit->id);

    mt_srand(424242);
    $expected = 0;
    for ($i = 0; $i < 250; $i++) {
        $amount = mt_rand(1, 9_999_999);
        if (mt_rand(0, 1) === 0) {
            $this->wallets->credit($wallet, $amount, 'kobo:credit:'.$i);
            $expected += $amount;
        } else {
            $this->wallets->debit($wallet, $amount, 'kobo:debit:'.$i);
            $expected -= $amount;
        }
    }

    $wallet->refresh();

    // Cached balance is an integer and matches the pure-integer expectation.
    expect($wallet->balance)->toBeInt()->toBe($expected)
        ->and($wallet->hold)->toBeInt();

    // Walk the ledger: each amount and balance_after is a whole integer, and the
    // running balance reconstructs exactly from integer arithmetic alone.
    $running = 0;
    $entries = WalletEntry::where('wallet_id', $wallet->id)->orderBy('id')->get();
    foreach ($entries as $entry) {
        expect($entry->amount)->toBeInt()
            ->and((float) $entry->amount)->toBe((float) (int) $entry->amount) // no fractional part
            ->and($entry->balance_after)->toBeInt();

        $running += $entry->entry_type === 'credit' ? $entry->amount : -$entry->amount;
        expect($entry->balance_after)->toBe($running);
    }

    expect($running)->toBe((int) $wallet->balance);
});
