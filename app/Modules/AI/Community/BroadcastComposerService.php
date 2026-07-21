<?php

namespace App\Modules\AI\Community;

use App\Modules\AI\Features\BroadcastComposer as BroadcastComposerFeature;
use App\Modules\Community\Contracts\BroadcastComposer;

/**
 * B6's real implementation of B4's BroadcastComposer seam (community.md POST
 * /broadcasts/ai-draft). Delegates to the token-economy feature (core tier, estate
 * voice, cached) and maps to B4's envelope. The ai_disabled degradation is kept
 * byte identical to B4's DisabledBroadcastComposer so the ai-draft endpoint branch
 * never changes; it never throws for a missing key.
 */
class BroadcastComposerService implements BroadcastComposer
{
    public function __construct(private BroadcastComposerFeature $feature) {}

    public function draft(int $estateId, array $bullets): array
    {
        $result = $this->feature->draft($estateId, $bullets);

        if (! ($result['available'] ?? false)) {
            // Identical to DisabledBroadcastComposer (CONVENTIONS ai-degraded).
            return [
                'status' => 'ai_disabled',
                'message' => 'AI drafting needs CasaPro Intelligence. Write your broadcast below and send it now.',
            ];
        }

        return [
            'status' => 'ok',
            'title' => $this->titleFrom($bullets),
            'body' => $result['formal'] ?? ($result['warm'] ?? ''),
        ];
    }

    /** A concise working title from the first intent bullet (B4 title is optional). */
    private function titleFrom(array $bullets): ?string
    {
        $first = trim((string) ($bullets[0] ?? ''));
        if ($first === '') {
            return null;
        }

        return mb_strimwidth($first, 0, 80, '');
    }
}
