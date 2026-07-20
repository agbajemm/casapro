<?php

namespace App\Support\Drivers;

/**
 * Mobile push abstraction. FCM implements this later; sending is stubbed in dev.
 */
interface PushDriver
{
    public function send(string $deviceToken, string $title, string $body, array $data = []): bool;

    public function sendToMany(array $deviceTokens, string $title, string $body, array $data = []): array;
}
