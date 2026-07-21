<?php

namespace App\Modules\Deposits\Policies;

use App\Models\User;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Shortlet\Support\Access;

/** Inspections are management-created; the party may view their own set. */
class InspectionPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function view(User $user, Inspection $inspection): bool
    {
        if (Access::manages($user)) {
            return true;
        }

        if ($inspection->booking_id && $inspection->booking?->stayer_user_id === $user->id) {
            return true;
        }

        return Access::occupiesUnit($user, $inspection->unit_id);
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }

    public function addPhotos(User $user, Inspection $inspection): bool
    {
        return Access::manages($user);
    }

    public function complete(User $user, Inspection $inspection): bool
    {
        return Access::manages($user);
    }

    public function requestReport(User $user, Inspection $inspection): bool
    {
        return Access::manages($user);
    }
}
