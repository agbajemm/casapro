<?php

namespace App\Modules\Push\Policies;

use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/**
 * Authorizes the HQ deliverability surfaces (push.md Section 2, checklist item 14).
 * The push_deliveries log and summary are platform observability, readable only by
 * an hq_admin. The role lives on the HQ sentinel team id 0 (DECISIONS.md), outside
 * estate scope, so a tenant user or any non-hq token is denied. Registered as
 * gate abilities in PushServiceProvider; the routes also carry EnsureHqAdmin, so
 * this is defense in depth honoring the contract's named Policy requirement.
 */
class HqPushPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isHqAdmin($user);
    }

    public function view(User $user): bool
    {
        return $this->isHqAdmin($user);
    }

    private function isHqAdmin(User $user): bool
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        return $user->hasRole('hq_admin');
    }
}
