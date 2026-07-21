<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\Access;

/** Receipts follow the underlying invoice's ownership; export is management + step-up. */
class ReceiptPolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $invoice->unit_id);
    }

    public function export(User $user): bool
    {
        return Access::manages($user);
    }
}
