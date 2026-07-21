<?php

namespace App\Modules\Shortlet\Seams\Fakes;

use App\Modules\Shortlet\Seams\StayerBadgeIssuer;
use Illuminate\Support\Str;

/** Deterministic-shape fake of the B3 Badge seam (dev + tests). */
class FakeStayerBadgeIssuer implements StayerBadgeIssuer
{
    public function issue(int $estateId, int $unitId, string $name, string $unitLabel, string $estateName, string $expiresAt): array
    {
        $token = 'b_'.Str::random(20);

        return [
            'type' => 'STAYER',
            'token' => $token,
            'reference' => 'badge_'.Str::random(12),
            'verify_url' => rtrim(config('app.url'), '/').'/v/'.$token,
            'expires_at' => $expiresAt,
        ];
    }

    public function revoke(int $estateId, string $reference): void
    {
        // No-op fake: the real B3 Badge Service revokes and kills the token.
    }
}
