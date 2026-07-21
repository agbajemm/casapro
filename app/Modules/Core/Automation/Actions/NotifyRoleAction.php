<?php

namespace App\Modules\Core\Automation\Actions;

use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\NotificationWriter;

/**
 * Notifies every active member of the estate holding the given role.
 * params: role, category, title, body?, deep_link?
 */
class NotifyRoleAction
{
    public function __invoke(array $params, ActionContext $context): array
    {
        $estate = Estate::find($context->estateId);
        if (! $estate) {
            return ['notified' => 0];
        }

        $members = $estate->members()
            ->wherePivot('role', $params['role'] ?? 'estate_manager')
            ->wherePivot('status', 'active')
            ->get();

        $writer = app(NotificationWriter::class);
        foreach ($members as $member) {
            $writer->push(
                $member,
                $params['category'] ?? 'community',
                $params['title'] ?? 'Automation',
                $params['body'] ?? null,
                $params['deep_link'] ?? null,
                $context->estateId,
                (bool) ($params['email'] ?? false),
            );
        }

        return ['notified' => $members->count()];
    }
}
