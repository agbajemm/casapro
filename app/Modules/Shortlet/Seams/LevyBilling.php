<?php

namespace App\Modules\Shortlet\Seams;

/**
 * Narrow seam over B2 Billing: raise the estate shortlet levy against the host
 * unit (shortlet.md, billing.md levies/invoice_items). B5 computes the amount
 * server-side in kobo and records it on the booking; the levy line itself is
 * raised by Billing. B2 rebinds the real implementation (docs/qa/REQUESTS.md);
 * the Fake records nothing beyond returning a reference so dev/tests stay green.
 */
interface LevyBilling
{
    /**
     * @return array{reference:string, total_kobo:int}
     */
    public function billHostUnitLevy(int $estateId, int $unitId, int $bookingId, int $perNightKobo, int $nights, int $totalKobo): array;
}
