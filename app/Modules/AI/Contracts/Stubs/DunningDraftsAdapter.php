<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\DunningDrafts;
use App\Modules\Billing\Models\DunningMessage;

/**
 * Integration adapter over B2's DunningMessage model, standing in until B2
 * publishes its own DunningDraftService. Writes AI-authored drafts (source=ai,
 * status=draft) that B2's console approves and sends. Filed in REQUESTS.md.
 */
class DunningDraftsAdapter implements DunningDrafts
{
    public function writeDraft(int $estateId, array $draft): int
    {
        if (! class_exists(DunningMessage::class)) {
            return 0; // Billing not present: Collections degrades to no-op.
        }

        $row = DunningMessage::withoutEstateScope()->create([
            'estate_id' => $estateId,
            'invoice_id' => $draft['invoice_id'],
            'tone_level' => $draft['tone_level'],
            'channel' => $draft['channel'] ?? 'email',
            'subject' => $draft['subject'] ?? null,
            'body' => $draft['body'],
            'status' => 'draft',
            'source' => 'ai',
        ]);

        return (int) $row->id;
    }
}
