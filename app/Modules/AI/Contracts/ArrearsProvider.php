<?php

namespace App\Modules\AI\Contracts;

/**
 * Seam over B2/Billing for the Collections Agent. Supplies the arrears segments
 * (age, amount, history) the nightly dunning batch reasons over. B6 only reads
 * here and writes drafts to dunning_messages; B2 owns approve/send.
 */
interface ArrearsProvider
{
    /**
     * @return array<int, array{user_id:int, occupancy_id:?int, amount_kobo:int, days_overdue:int, invoice_ref:?string, payment_link:?string, history_summary:string}>
     */
    public function openArrears(int $estateId): array;
}
