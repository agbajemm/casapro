<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Wallet;
use App\Modules\Billing\Support\Access;

/** Wallets: management estate-wide; residents only their own unit wallet. */
class WalletPolicy
{
    public function view(User $user, Wallet $wallet): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $wallet->unit_id);
    }

    public function viewEntries(User $user, Wallet $wallet): bool
    {
        return $this->view($user, $wallet);
    }
}
