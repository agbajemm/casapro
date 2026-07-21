<?php

namespace App\Modules\AI\Support;

use RuntimeException;

/** Friendly rejection of absurd or unreadable image inputs before any spend. */
class ImageRejectedException extends RuntimeException {}
