<?php

namespace App\Modules\Deliveries\Seams;

/**
 * Narrow seam over B3 Access for minting a purpose:delivery gate code (same pattern
 * as B5's AccessGateCodeMinter). B10 never touches the access_codes table: it holds
 * only the returned reference, and the plaintext code/QR live past this boundary
 * only in the single mint response the resident forwards to the courier.
 *
 * A delivery code is a short-window single-use (or bounded multi-use for a recurring
 * saved vendor) M2 code. Verifying it at the gate yields verdict:allow meaning "log
 * arrival, notify resident" and entry_grant:false: it is NOT an entry grant
 * (SECURITY.md 17.2). Entry still resolves to resident approval or a standing policy.
 */
interface DeliveryCodeMinter
{
    /**
     * Mint a purpose:delivery gate code.
     *
     * @return array{id:int, code:string, qr_token:string, purpose:string, type:string, max_uses:?int, starts_at:string, ends_at:string}
     */
    public function mintDeliveryCode(
        int $estateId,
        int $unitId,
        string $windowStart,
        string $windowEnd,
        ?int $maxUses = 1,
    ): array;
}
