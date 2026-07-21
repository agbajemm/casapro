<?php

namespace App\Modules\Community\Policies;

use App\Models\User;

/**
 * Notification center (community.md). Every authenticated caller reads and marks
 * their OWN notifications; the query is always scoped to the caller's user id in the
 * controller, so there is no cross-user exposure. Invoked directly via policyAllows()
 * (the Notification model is a Core, non-tenant model without a Gate map entry).
 */
class NotificationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function markRead(User $user): bool
    {
        return true;
    }
}
