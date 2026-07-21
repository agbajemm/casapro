<?php

namespace App\Modules\Amenities\Policies;

use App\Models\User;
use App\Modules\Amenities\Models\AmenityRule;
use App\Modules\Amenities\Support\AmenityAccess;

/**
 * Amenity booking rules (amenities.md). Members read the rules that govern their
 * bookings; management edits them. Invoked directly via policyAllows() since the
 * rules ability keys off the parent amenity, not a loaded AmenityRule.
 */
class AmenityRulePolicy
{
    public function view(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function update(User $user): bool
    {
        return AmenityAccess::manages($user);
    }

    /** Gate map hook for a loaded rule model (unused; abilities are class-level). */
    public function viewModel(User $user, AmenityRule $rule): bool
    {
        return AmenityAccess::member($user);
    }
}
