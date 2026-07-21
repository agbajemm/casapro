<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Community\Models\Document;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Document vault (community.md, checklist item 13). Estate-scope docs are visible to
 * all residents; per-unit docs only to that unit's active occupants (checked at
 * issue). Management uploads and deletes. Deny-by-default.
 */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return CommunityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return CommunityAccess::manages($user);
    }

    public function delete(User $user, Document $document): bool
    {
        return CommunityAccess::manages($user, (int) $document->estate_id);
    }

    /**
     * Membership/ownership check at signed-URL issue time. Estate-scope docs to any
     * member; unit-scope docs only to that unit's active occupants (or management).
     */
    public function view(User $user, Document $document): bool
    {
        if ($document->scope === 'estate') {
            return CommunityAccess::member($user, (int) $document->estate_id);
        }

        if (CommunityAccess::manages($user, (int) $document->estate_id)) {
            return true;
        }

        return Access::occupiesUnit($user, $document->unit_id, (int) $document->estate_id);
    }
}
