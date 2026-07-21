<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\PenaltyRule;

/**
 * Computes arrears statements and penalty accrual server-side (billing.md).
 * Money is integer kobo throughout.
 */
class ArrearsService
{
    /**
     * @return array{unit_id:int, balance:int, oldest_due_at:?string, penalty_accrued:int, invoices:array<int,array<string,mixed>>}
     */
    public function statement(int $unitId): array
    {
        $open = Invoice::where('unit_id', $unitId)
            ->where('balance', '>', 0)
            ->orderBy('due_at')
            ->get();

        $balance = (int) $open->sum('balance');
        $penalty = (int) $open->sum('penalty_accrued');
        $oldest = $open->first()?->due_at;

        return [
            'unit_id' => $unitId,
            'balance' => $balance,
            'oldest_due_at' => $oldest?->toIso8601String(),
            'penalty_accrued' => $penalty,
            'invoices' => $open->map(fn (Invoice $i) => [
                'id' => $i->id,
                'amount' => (int) $i->amount,
                'balance' => (int) $i->balance,
                'status' => $i->status,
                'due_at' => $i->due_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Accrue penalty on an overdue invoice per the active rule, once past grace.
     * Returns the penalty added (kobo). Server-authoritative.
     */
    public function accruePenalty(Invoice $invoice, ?PenaltyRule $rule = null): int
    {
        $rule ??= PenaltyRule::where('active', true)->first();

        if (! $rule || $invoice->balance <= 0 || $invoice->due_at === null) {
            return 0;
        }

        if ($invoice->due_at->copy()->addDays($rule->grace_days)->isFuture()) {
            return 0;
        }

        $penalty = $rule->penaltyFor((int) $invoice->balance);

        if ($penalty > 0) {
            $invoice->forceFill([
                'penalty_accrued' => (int) $invoice->penalty_accrued + $penalty,
                'balance' => (int) $invoice->balance + $penalty,
                'status' => 'overdue',
            ])->save();
        }

        return $penalty;
    }
}
