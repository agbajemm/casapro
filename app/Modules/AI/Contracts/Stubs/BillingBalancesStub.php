<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Models\User;
use App\Modules\AI\Contracts\BillingBalances;

/** Stub until B2 balance read lands (filed in REQUESTS.md). Never charges. */
class BillingBalancesStub implements BillingBalances
{
    public function balanceForCaller(User $caller, int $estateId): array
    {
        return ['balance_kobo' => 0, 'currency' => 'NGN', 'oldest_due_invoice_ref' => null, 'pay_deep_link' => null];
    }
}
