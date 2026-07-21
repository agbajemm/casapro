<?php

namespace App\Modules\AI\Contracts;

use App\Models\User;

/**
 * Seam over B2/Billing. Read-only balance for the caller. Money-moving intents
 * NEVER execute here: the concierge returns the payment deep link instead.
 */
interface BillingBalances
{
    /**
     * @return array{balance_kobo:int, currency:string, oldest_due_invoice_ref:?string, pay_deep_link:?string}
     */
    public function balanceForCaller(User $caller, int $estateId): array;
}
