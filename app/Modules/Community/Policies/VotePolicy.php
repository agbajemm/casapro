<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\Poll;
use App\Modules\Community\Support\CommunityAccess;

/**
 * Casting a ballot (community.md, checklist item 11). Only an active member of the
 * estate may vote; a non-member is denied (403). Invoked directly via policyAllows()
 * because the Poll model already resolves to PollPolicy in the Gate map.
 */
class VotePolicy
{
    public function cast(User $user, Poll $poll): bool
    {
        return CommunityAccess::member($user, (int) $poll->estate_id);
    }
}
