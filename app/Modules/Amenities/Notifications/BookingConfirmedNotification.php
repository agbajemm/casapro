<?php

namespace App\Modules\Amenities\Notifications;

/** The resident is told their amenity booking is confirmed (amenities.md). */
class BookingConfirmedNotification extends AmenityNotification
{
    public function __construct(
        int $estateId,
        public readonly int $reservationId,
        public readonly string $amenityName,
    ) {
        parent::__construct($estateId);
    }

    public function title(): string
    {
        return 'Your booking is confirmed';
    }

    public function body(): ?string
    {
        return "Your {$this->amenityName} booking is confirmed. Show your QR code at check-in.";
    }

    public function deepLink(): string
    {
        return '/amenities/reservations/'.$this->reservationId;
    }

    protected function collapseKey(): string
    {
        return 'reservation-'.$this->reservationId;
    }
}
