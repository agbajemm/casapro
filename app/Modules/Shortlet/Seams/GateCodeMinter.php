<?php

namespace App\Modules\Shortlet\Seams;

/**
 * Narrow seam over B3 Access (gate code minting). B5 composes check-in and tour
 * scheduling through this interface; B3 rebinds the real implementation at
 * integration (docs/qa/REQUESTS.md). The Fake serves dev and tests.
 *
 * The Access Service mints and revokes the actual access_codes rows and writes
 * its own audit_logs rows (SEC-P2-11); B5 only holds the returned reference and
 * never stores the plaintext code beyond the single reveal boundary.
 */
interface GateCodeMinter
{
    /**
     * Mint a time-boxed gate code for a shortlet stay window.
     *
     * @return array{code:string, qr_token:string, reference:string, window_start:string, window_end:string, max_uses:?int}
     */
    public function mintStayCode(int $estateId, int $unitId, string $windowStart, string $windowEnd, ?int $maxUses = null): array;

    /**
     * Mint a single-use, short-window gate pre-clearance code for a tour visit
     * (access_codes purpose "tour").
     *
     * @return array{code:string, qr_token:string, reference:string, window_start:string, window_end:string, max_uses:int}
     */
    public function mintTourPreclearance(int $estateId, ?int $unitId, string $windowStart, string $windowEnd): array;

    /** Void a previously minted code by its reference (checkout revocation sweep). */
    public function revoke(int $estateId, string $reference): void;
}
