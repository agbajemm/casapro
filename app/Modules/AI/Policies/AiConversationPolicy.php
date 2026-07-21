<?php

namespace App\Modules\AI\Policies;

use App\Models\User;
use App\Modules\AI\Models\AiConversation;

/**
 * ai.md conversation policies. manager_copilot requires an estate management role
 * (a resident creating it gets 403, SECURITY.md b6 item 8). A user may only view,
 * read and message their own conversations.
 */
class AiConversationPolicy
{
    public const MANAGEMENT_ROLES = ['estate_admin', 'estate_manager'];

    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Surface-aware create gate. */
    public function create(User $user, string $surface = 'concierge'): bool
    {
        if ($surface === 'manager_copilot') {
            return $user->hasAnyRole(self::MANAGEMENT_ROLES);
        }

        return true;
    }

    public function view(User $user, AiConversation $conversation): bool
    {
        return $this->owns($user, $conversation);
    }

    public function message(User $user, AiConversation $conversation): bool
    {
        return $this->owns($user, $conversation);
    }

    private function owns(User $user, AiConversation $conversation): bool
    {
        return (int) $conversation->user_id === (int) $user->id;
    }
}
