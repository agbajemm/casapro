<?php

namespace App\Modules\AI\Support;

use RuntimeException;

/** Raised when the provider is unreachable or the per-estate circuit is open. */
class AiUnavailableException extends RuntimeException {}
