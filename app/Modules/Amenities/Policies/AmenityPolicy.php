<?php

namespace App\Modules\Amenities\Policies;

use App\Models\User;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Support\AmenityAccess;

/**
 * Amenity registry (amenities.md). Any active member reads the registry and
 * availability; management creates, edits and runs the usage report.
 */
class AmenityPolicy
{
    public function viewAny(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function view(User $user, Amenity $amenity): bool
    {
        return AmenityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return AmenityAccess::manages($user);
    }

    public function update(User $user, Amenity $amenity): bool
    {
        return AmenityAccess::manages($user);
    }

    public function report(User $user): bool
    {
        return AmenityAccess::manages($user);
    }
}
