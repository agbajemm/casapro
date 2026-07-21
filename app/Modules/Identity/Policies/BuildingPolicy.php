<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Identity\Models\Building;

/**
 * Deny-by-default (SECURITY.md 6). Members read; admin/manager write; admin deletes.
 * ResolveEstate already proved membership, so member-level reads return true.
 */
class BuildingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Building $building): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function update(User $user, Building $building): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function delete(User $user, Building $building): bool
    {
        return $user->hasRole('estate_admin');
    }
}
