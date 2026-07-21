<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }
}
