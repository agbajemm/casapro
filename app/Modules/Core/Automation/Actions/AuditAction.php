<?php

namespace App\Modules\Core\Automation\Actions;

use App\Modules\Core\Services\AuditWriter;

/**
 * Writes an audit row from an automation. params: action, subject_type?, subject_id?
 */
class AuditAction
{
    public function __invoke(array $params, ActionContext $context): array
    {
        app(AuditWriter::class)->write(
            action: $params['action'] ?? $context->event::trigger(),
            estateId: $context->estateId,
            actorId: null,
            actorKind: 'system',
            subjectType: $params['subject_type'] ?? null,
            subjectId: isset($params['subject_id']) ? (int) $params['subject_id'] : null,
            payload: $context->event->snapshot(),
        );

        return ['audited' => true];
    }
}
