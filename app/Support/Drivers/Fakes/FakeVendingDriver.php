<?php

namespace App\Support\Drivers\Fakes;

use App\Support\Drivers\VendingDriver;
use Illuminate\Support\Str;

class FakeVendingDriver implements VendingDriver
{
    public function vend(string $meterNumber, int $amountKobo, array $meta = []): array
    {
        return [
            // 20-digit STS-style token, deterministic enough for demos.
            'token' => implode('-', str_split(str_pad((string) crc32($meterNumber.$amountKobo), 20, '7'), 4)),
            'units' => round($amountKobo / 100 / 209.5, 2),
            'reference' => 'FAKE-VEND-'.Str::upper(Str::random(10)),
        ];
    }

    public function status(string $reference): array
    {
        return ['reference' => $reference, 'status' => 'success'];
    }
}
