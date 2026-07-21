<?php

namespace App\Modules\Badge\Services;

use App\Modules\Badge\Models\Badge;
use Illuminate\Support\Str;

/**
 * Badge token scheme (badge.md 3.1, SECURITY.md 8A.2). Each badge holds a random
 * per-badge seed (encrypted at rest). The QR token is a deterministic HMAC of the
 * badge id and the current rotation timestamp keyed by that seed, so:
 *  - it is unforgeable without the seed,
 *  - it rotates whenever rotated_at advances (daily), honoring an overlap grace,
 *  - clearing the seed on occupancy close makes every past token unverifiable.
 * The plaintext token is never stored; only its SHA-256 lookup hash is persisted.
 */
class BadgeTokenService
{
    public const PREFIX = 'bdg';

    public function newSeed(): string
    {
        return Str::random(48);
    }

    /** Derive the current token for a badge from its seed and rotation stamp. */
    public function tokenFor(Badge $badge): ?string
    {
        if ($badge->token_seed === null) {
            return null;
        }

        $material = $badge->id.'|'.$badge->rotated_at?->getTimestamp();
        $sig = substr(hash_hmac('sha256', $material, $badge->token_seed), 0, 40);

        return self::PREFIX.'_'.$sig;
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
