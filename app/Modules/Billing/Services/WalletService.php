<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Wallet;
use App\Modules\Billing\Models\WalletEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Double-entry wallet ledger (SECURITY.md 9, billing.md). Invariants held by
 * construction and proven by property tests:
 *
 * - balance = sum(credit amounts) - sum(debit amounts).
 * - hold = sum(hold amounts) - sum(release amounts) and is never negative.
 * - amount is always a positive integer kobo magnitude; entry_type carries sign.
 *
 * Every mutation locks the wallet row so concurrent posts serialize and the
 * running balance_after can never fork. Entries are append-only.
 */
class WalletService
{
    public function forUnit(int $estateId, int $unitId): Wallet
    {
        return Wallet::firstOrCreate(
            ['estate_id' => $estateId, 'unit_id' => $unitId],
            ['balance' => 0, 'hold' => 0],
        );
    }

    public function credit(Wallet $wallet, int $amount, string $reference, array $meta = []): WalletEntry
    {
        return $this->post($wallet, 'credit', $amount, $reference, $meta);
    }

    public function debit(Wallet $wallet, int $amount, string $reference, array $meta = []): WalletEntry
    {
        return $this->post($wallet, 'debit', $amount, $reference, $meta);
    }

    public function hold(Wallet $wallet, int $amount, string $reference, array $meta = []): WalletEntry
    {
        return $this->post($wallet, 'hold', $amount, $reference, $meta);
    }

    public function release(Wallet $wallet, int $amount, string $reference, array $meta = []): WalletEntry
    {
        return $this->post($wallet, 'release', $amount, $reference, $meta);
    }

    /**
     * Post a single ledger entry under a row lock.
     */
    public function post(Wallet $wallet, string $type, int $amount, string $reference, array $meta = []): WalletEntry
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Wallet entry amount must be a positive kobo magnitude.');
        }

        if (! in_array($type, ['credit', 'debit', 'hold', 'release'], true)) {
            throw new InvalidArgumentException("Unknown wallet entry type: {$type}.");
        }

        return DB::transaction(function () use ($wallet, $type, $amount, $reference, $meta) {
            /** @var Wallet $locked */
            $locked = Wallet::withoutEstateScope()
                ->whereKey($wallet->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $balance = (int) $locked->balance;
            $hold = (int) $locked->hold;

            match ($type) {
                'credit' => $balance += $amount,
                'debit' => $balance -= $amount,
                'hold' => $hold += $amount,
                'release' => $hold -= $amount,
            };

            if ($hold < 0) {
                throw new RuntimeException('Wallet hold cannot go negative (SECURITY.md 9).');
            }

            $locked->forceFill(['balance' => $balance, 'hold' => $hold])->save();

            $entry = new WalletEntry([
                'estate_id' => $locked->estate_id,
                'wallet_id' => $locked->id,
                'entry_type' => $type,
                'amount' => $amount,
                'reference' => $reference,
                'balance_after' => $balance,
                'meta' => $meta ?: null,
                'posted_at' => now(),
            ]);
            $entry->estate_id = $locked->estate_id;
            $entry->save();

            // Refresh the caller's instance so it reflects the committed totals.
            $wallet->forceFill(['balance' => $balance, 'hold' => $hold]);

            return $entry;
        });
    }

    /**
     * The invariant used by property tests and reconciliation self-checks.
     */
    public function ledgerBalance(Wallet $wallet): int
    {
        $credits = (int) WalletEntry::withoutEstateScope()
            ->where('wallet_id', $wallet->id)->where('entry_type', 'credit')->sum('amount');
        $debits = (int) WalletEntry::withoutEstateScope()
            ->where('wallet_id', $wallet->id)->where('entry_type', 'debit')->sum('amount');

        return $credits - $debits;
    }

    public function ledgerHold(Wallet $wallet): int
    {
        $holds = (int) WalletEntry::withoutEstateScope()
            ->where('wallet_id', $wallet->id)->where('entry_type', 'hold')->sum('amount');
        $releases = (int) WalletEntry::withoutEstateScope()
            ->where('wallet_id', $wallet->id)->where('entry_type', 'release')->sum('amount');

        return $holds - $releases;
    }
}
