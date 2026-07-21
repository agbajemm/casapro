<?php

namespace App\Modules\Deliveries\Policies;

use App\Models\User;
use App\Modules\Deliveries\Models\SavedVendor;

/**
 * Owner-only on saved vendors (deliveries.md 2.1). NO-TENANT /me group: a user
 * reads and edits only their own recurring vendors, independent of any estate.
 */
class SavedVendorPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, SavedVendor $vendor): bool
    {
        return $vendor->user_id === $user->id;
    }

    public function update(User $user, SavedVendor $vendor): bool
    {
        return $vendor->user_id === $user->id;
    }

    public function delete(User $user, SavedVendor $vendor): bool
    {
        return $vendor->user_id === $user->id;
    }
}
