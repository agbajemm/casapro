<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Access\Support\Access;

/** Object-level ownership on vehicles: a resident manages only their own. */
class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return Access::isMember($user);
    }

    public function create(User $user): bool
    {
        return Access::isMember($user);
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $this->owns($user, $vehicle) || Access::manages($user);
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $this->owns($user, $vehicle) || Access::manages($user);
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $this->owns($user, $vehicle) || Access::manages($user);
    }

    private function owns(User $user, Vehicle $vehicle): bool
    {
        return $vehicle->created_by === $user->id
            || Access::occupiesUnit($user, $vehicle->unit_id, $vehicle->estate_id);
    }
}
