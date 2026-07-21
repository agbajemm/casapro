<?php

namespace App\Modules\Core\Automation\Actions;

use App\Modules\Core\Services\AuditWriter;

/**
 * On occupancy.closed / booking.checkout: the revocation sweep that downstream
 * modules (Access B3, Badge B3, WiFi B3/B9) hook into. B1 records the sweep and
 * audits it; the concrete revocations register their own handlers on the shared
 * ActionRegistry when those modules land.
 */
class RevocationSweepAction
{
    public function __invoke(array $params, ActionContext $context): array
    {
        app(AuditWriter::class)->write(
            action: 'access.revocation_swept',
            estateId: $context->estateId,
            actorId: null,
            actorKind: 'system',
            subjectType: 'unit_occupancy',
            subjectId: (int) $context->payload('occupancy_id'),
            payload: $context->event->snapshot(),
        );

        return ['swept' => true];
    }
}
