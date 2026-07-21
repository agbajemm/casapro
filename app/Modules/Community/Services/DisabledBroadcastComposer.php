<?php

namespace App\Modules\Community\Services;

use App\Modules\Community\Contracts\BroadcastComposer;

/**
 * Default (keyless) broadcast composer. When CasaPro Intelligence is not wired, the
 * ai-draft endpoint degrades to HTTP 200 with status "ai_disabled" and a designed
 * human message (never an error envelope, CONVENTIONS AI-degraded responses). B6
 * binds the real composer over this via a REQUESTS entry.
 */
class DisabledBroadcastComposer implements BroadcastComposer
{
    public function draft(int $estateId, array $bullets): array
    {
        return [
            'status' => 'ai_disabled',
            'message' => 'AI drafting needs CasaPro Intelligence. Write your broadcast below and send it now.',
        ];
    }
}
