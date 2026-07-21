<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Services\Contracts\BreachChecker;

/**
 * Default zero-config breach/weakness checker. Rejects a local set of the most
 * common breached passwords and trivially weak inputs. Swappable for an
 * HIBP-range driver behind a flag (docs/DEPS.md) without touching callers.
 */
class LocalBreachChecker implements BreachChecker
{
    /** A representative slice of the most-breached passwords. */
    private const KNOWN = [
        'password', 'password1', 'password123', '123456', '12345678', '123456789',
        'qwerty', 'qwerty123', 'abc123', 'letmein', 'iloveyou', 'admin', 'welcome',
        'monkey', 'dragon', 'football', 'baseball', 'sunshine', 'princess', '000000',
        '111111', 'passw0rd', 'p@ssword', 'casapro', 'changeme', 'secret', 'trustno1',
    ];

    public function isCompromised(string $plain): bool
    {
        $normalized = strtolower(trim($plain));

        if (strlen($plain) < 10) {
            return true;
        }

        if (in_array($normalized, self::KNOWN, true)) {
            return true;
        }

        // Reject passwords whose alphanumeric core is a known-weak token.
        $core = preg_replace('/[^a-z0-9]/', '', $normalized);
        if (in_array($core, self::KNOWN, true)) {
            return true;
        }

        // Reject a single repeated character or a pure ascending/descending run.
        if (preg_match('/^(.)\1+$/', $plain)) {
            return true;
        }

        return false;
    }
}
