<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\MeterReadings;

/** Stub until B3 Utilities meter readings land (filed in REQUESTS.md). */
class MeterReadingsStub implements MeterReadings
{
    public function draftReading(int $estateId, array $draft): array
    {
        return ['status' => 'draft', 'accepted' => false];
    }
}
