<?php

namespace App\Modules\Shortlet\Seams\Fakes;

use App\Modules\Shortlet\Seams\LevyBilling;
use Illuminate\Support\Str;

/** Fake of the B2 Billing levy seam (dev + tests): records nothing, echoes a ref. */
class FakeLevyBilling implements LevyBilling
{
    public function billHostUnitLevy(int $estateId, int $unitId, int $bookingId, int $perNightKobo, int $nights, int $totalKobo): array
    {
        return [
            'reference' => 'levy_shortlet_'.$bookingId.'_'.Str::random(6),
            'total_kobo' => $totalKobo,
        ];
    }
}
