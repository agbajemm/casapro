<?php

namespace App\Support\Drivers;

/**
 * Identity verification abstraction (PLAYBOOK M10, SmileID later).
 */
interface IdentityDriver
{
    /**
     * Verify an identity document plus selfie. Returns
     * ['status' => 'verified'|'pending'|'rejected', 'reference' => ..., 'details' => [...]].
     */
    public function verify(array $documentMedia, array $selfieMedia, array $declared): array;
}
