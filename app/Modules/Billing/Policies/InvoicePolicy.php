<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\Access;

/** Invoices: management estate-wide; residents object-level on their own units. */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function viewOwn(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }

    public function generate(User $user): bool
    {
        return Access::manages($user);
    }

    public function export(User $user): bool
    {
        return Access::manages($user);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $invoice->unit_id);
    }

    public function viewArrears(User $user, ?Invoice $invoice = null): bool
    {
        return Access::manages($user);
    }
}
