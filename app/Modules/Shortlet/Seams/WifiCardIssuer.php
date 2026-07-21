<?php

namespace App\Modules\Shortlet\Seams;

/**
 * Narrow seam over B3 WiFi (guest card). B5 never stores plaintext WiFi
 * passwords: the card is reference-only (a reveal_token), the WiFi Service holds
 * the encrypted secret and writes its own audit row. B3 rebinds the real
 * implementation at integration; the Fake serves dev and tests.
 */
interface WifiCardIssuer
{
    /**
     * Issue a guest WiFi card for the booking window.
     *
     * @return array{ssid:string, reveal_token:string, reference:string, wifi_qr:string, expires_at:string}
     */
    public function issueCard(int $estateId, int $unitId, string $expiresAt): array;

    /** Expire the card (checkout sweep). */
    public function expire(int $estateId, string $reference): void;
}
