<?php

namespace App\Modules\AI\Contracts;

/**
 * Seam over B2/Billing for the Collections Agent (PLAYBOOK 7 feature 2). B2 owns
 * the `dunning_messages` table and the approve/send flow; B6 only writes drafts
 * through here. B2's own migration comment names this seam ("B6 writes drafts via
 * the DunningDraftService seam"). Until B2 publishes a concrete service the
 * default binding is a thin adapter over B2's DunningMessage model; the wiring is
 * filed in docs/qa/REQUESTS.md.
 */
interface DunningDrafts
{
    /**
     * @param  array{invoice_id:int, tone_level:int, channel?:string, subject:?string, body:string}  $draft
     * @return int the created draft id (0 when the billing table is unavailable)
     */
    public function writeDraft(int $estateId, array $draft): int;
}
