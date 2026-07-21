<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/**
 * SOS lifecycle (ops.md, checklist item 6). Security/management consoles only;
 * raiser PII is redacted by the controller presenter for every consumer.
 */
class SosPolicy
{
    public function viewAny(User $user): bool
    {
        return OpsAccess::security($user);
    }

    public function view(User $user): bool
    {
        return OpsAccess::security($user);
    }

    public function acknowledge(User $user): bool
    {
        return OpsAccess::security($user);
    }

    public function resolve(User $user): bool
    {
        return OpsAccess::security($user);
    }
}
