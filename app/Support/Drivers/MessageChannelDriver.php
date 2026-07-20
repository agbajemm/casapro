<?php

namespace App\Support\Drivers;

/**
 * WhatsApp/SMS channel abstraction (PLAYBOOK Section 2.11). Interface-stubbed for later.
 */
interface MessageChannelDriver
{
    /** $channel is 'sms' or 'whatsapp'. $to is E.164. Returns a provider message id. */
    public function send(string $channel, string $to, string $message): string;
}
