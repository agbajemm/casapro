<?php

namespace App\Modules\Push\Support;

use RuntimeException;

/**
 * Thrown when a push title or body would leak content the B3 redaction rule bans
 * (balances or amounts owed, gate/access codes, WiFi passwords, OTPs, or a private
 * message body beyond a short preview). Raised centrally by RedactionGuard so no
 * send path can emit a lock-screen leak; a thrown guard is a build/test failure,
 * not a runtime-swallowed condition.
 */
class RedactionException extends RuntimeException {}
