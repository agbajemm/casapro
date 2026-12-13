<?php

namespace App\Modules\Billing\Contracts;

/**
 * Read seam over Billing arrears. Supplies open-arrears segments (age, amount,
 * history) per estate for announcement targeting and dunning. Read-only: Billing
 * owns every write.
 */
interface ArrearsProvider
{
    /**
     * @return array<int, array{user_id:int, occupancy_id:?int, amount_kobo:int, days_overdue:int, invoice_ref:?string, payment_link:?string, history_summary:string}>
     */
    public function openArrears(int $estateId): array;
}
