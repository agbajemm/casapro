<?php

namespace App\Modules\Core\Services\Contracts;

/**
 * Server-side breach/weakness check on every password set (SECURITY.md 4.1,
 * SEC-P2-09). The HIBP range-API driver lives behind a flag; the default is the
 * local dataset checker. See docs/DEPS.md for the HIBP driver request.
 */
interface BreachChecker
{
    /** True if the password is known-breached or trivially weak (must be rejected). */
    public function isCompromised(string $plain): bool;
}
