<?php

namespace App\Support\Drivers;

/**
 * Prepaid utility vending abstraction (PLAYBOOK M5). STS-generic driver shape.
 */
interface VendingDriver
{
    /** Vend a token for a meter. Amount in kobo. Returns ['token' => ..., 'units' => ..., 'reference' => ...]. */
    public function vend(string $meterNumber, int $amountKobo, array $meta = []): array;

    /** Query a previous vend by reference. */
    public function status(string $reference): array;
}
