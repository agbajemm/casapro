<?php

namespace App\Support\Drivers\Fakes;

use App\Support\Drivers\PushDriver;
use Illuminate\Support\Facades\Log;

class FakePushDriver implements PushDriver
{
    public function send(string $deviceToken, string $title, string $body, array $data = []): bool
    {
        Log::debug('FakePushDriver: push suppressed', compact('deviceToken', 'title', 'body'));

        return true;
    }

    public function sendToMany(array $deviceTokens, string $title, string $body, array $data = []): array
    {
        return array_fill_keys($deviceTokens, true);
    }
}
