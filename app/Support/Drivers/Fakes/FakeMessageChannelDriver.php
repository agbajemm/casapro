<?php

namespace App\Support\Drivers\Fakes;

use App\Support\Drivers\MessageChannelDriver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FakeMessageChannelDriver implements MessageChannelDriver
{
    public function send(string $channel, string $to, string $message): string
    {
        Log::debug("FakeMessageChannelDriver: {$channel} to {$to} suppressed", ['message' => $message]);

        return 'fake-msg-'.Str::lower(Str::random(10));
    }
}
