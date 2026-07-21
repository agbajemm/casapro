<?php

namespace App\Modules\Shortlet\Seams\Fakes;

use App\Modules\Shortlet\Seams\GateCodeMinter;
use Illuminate\Support\Str;

/** Deterministic-shape fake of the B3 Access gate code seam (dev + tests). */
class FakeGateCodeMinter implements GateCodeMinter
{
    public function mintStayCode(int $estateId, int $unitId, string $windowStart, string $windowEnd, ?int $maxUses = null): array
    {
        return [
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'qr_token' => 'g_'.Str::random(20),
            'reference' => 'ac_stay_'.Str::random(12),
            'window_start' => $windowStart,
            'window_end' => $windowEnd,
            'max_uses' => $maxUses,
        ];
    }

    public function mintTourPreclearance(int $estateId, ?int $unitId, string $windowStart, string $windowEnd): array
    {
        return [
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'qr_token' => 'g_tour_'.Str::random(16),
            'reference' => 'ac_tour_'.Str::random(12),
            'window_start' => $windowStart,
            'window_end' => $windowEnd,
            'max_uses' => 1,
        ];
    }

    public function revoke(int $estateId, string $reference): void
    {
        // No-op fake: the real B3 Access Service voids the access_codes row.
    }
}
