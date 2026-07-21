<?php

namespace App\Modules\Amenities\Support;

use RuntimeException;

/**
 * Raised by the reservation service when a slot cannot be taken (at/over capacity,
 * overlaps the caller's own booking, inside quiet hours, or a shared-lift/bay
 * overlap). The controller maps it to 409 conflict.
 */
class BookingConflictException extends RuntimeException
{
    public function __construct(string $message = 'That slot is fully booked. Pick another time.')
    {
        parent::__construct($message);
    }
}
