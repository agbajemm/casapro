<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\AI\Contracts\BillingBalances;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Implements B6's read-only BillingBalances seam over B2/Billing. The concierge
 * reads the caller's own balance; money-moving intents never execute here, they
 * resolve to a pay deep link (SECURITY.md 12.5).
 */
class BillingBalancesAdapter implements BillingBalances
{
    /**
     * @return array{balance_kobo:int, currency:string, oldest_due_invoice_ref:?string, pay_deep_link:?string}
     */
    public function balanceForCaller(User $caller, int $estateId): array
    {
        $unitIds = UnitOccupancy::where('user_id', $caller->id)
            ->where('estate_id', $estateId)
            ->where('status', 'active')
            ->pluck('unit_id')
            ->all();

        if ($unitIds === []) {
            return ['balance_kobo' => 0, 'currency' => 'NGN', 'oldest_due_invoice_ref' => null, 'pay_deep_link' => null];
        }

        $open = Invoice::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->whereIn('unit_id', $unitIds)
            ->where('balance', '>', 0)
            ->orderBy('due_at')
            ->get();

        $balance = (int) $open->sum('balance');
        $oldest = $open->first();

        return [
            'balance_kobo' => $balance,
            'currency' => 'NGN',
            'oldest_due_invoice_ref' => $oldest ? 'invoice:'.$oldest->id : null,
            'pay_deep_link' => $oldest ? '/pay/invoice/'.$oldest->id : null,
        ];
    }
}
