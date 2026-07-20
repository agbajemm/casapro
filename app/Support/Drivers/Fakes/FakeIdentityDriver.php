<?php

namespace App\Support\Drivers\Fakes;

use App\Support\Drivers\IdentityDriver;
use Illuminate\Support\Str;

class FakeIdentityDriver implements IdentityDriver
{
    public function verify(array $documentMedia, array $selfieMedia, array $declared): array
    {
        return [
            'status' => 'pending',
            'reference' => 'FAKE-ID-'.Str::upper(Str::random(10)),
            'details' => ['note' => 'Fake driver: manual manager review required.'],
        ];
    }
}
