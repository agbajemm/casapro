<?php

namespace App\Modules\Payments\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\Access;
use App\Modules\Payments\Models\Payment;

/** Checkout by the occupant or management; refund/match/reject are management. */
class PaymentPolicy
{
    public function checkout(User $user, ?Invoice $invoice = null): bool
    {
        if (Access::manages($user)) {
            return true;
        }

        return $invoice ? Access::occupiesUnit($user, $invoice->unit_id) : Access::roleIn($user) !== null;
    }

    public function refund(User $user, Payment $payment): bool
    {
        return Access::manages($user);
    }

    public function match(User $user, Payment $payment): bool
    {
        return Access::manages($user);
    }

    public function reject(User $user, Payment $payment): bool
    {
        return Access::manages($user);
    }

    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }
}
