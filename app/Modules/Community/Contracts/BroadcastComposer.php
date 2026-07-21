<?php

namespace App\Modules\Community\Contracts;

/**
 * Seam for the AI broadcast composer (community.md, POST /broadcasts/ai-draft). B6
 * owns the real implementation; until it lands, DisabledBroadcastComposer returns
 * the designed disabled state. draft() returns either the drafted envelope payload
 * (status "ok") or the degraded payload (status "ai_disabled"); it NEVER throws for
 * a missing key (CONVENTIONS AI-degraded responses).
 *
 * @see \App\Modules\Community\Services\DisabledBroadcastComposer
 */
interface BroadcastComposer
{
    /**
     * @param  array<int, string>  $bullets  intent bullets supplied by the manager
     * @return array{status:string, message?:string, title?:string, body?:string}
     */
    public function draft(int $estateId, array $bullets): array;
}
