<?php

namespace App\Modules\Badge\Services;

use App\Modules\Badge\Events\BadgeIssued;
use App\Modules\Badge\Events\BadgeRevoked;
use App\Modules\Badge\Events\BadgeRotated;
use App\Modules\Badge\Models\Badge;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Facades\URL;

/**
 * Badge lifecycle (badge.md 3, 4). Issues one badge per active occupancy, rotates
 * the signed token on a 24h floor, and revokes instantly on occupancy close by
 * clearing the seed and lookup hashes. Every issue, rotation, and revoke writes an
 * audit_logs row and fires the matching Automation event.
 */
class BadgeService
{
    public const TTL_SECONDS = 86400;

    public function __construct(
        private BadgeTokenService $tokens,
        private AuditWriter $audit,
        private AutomationDispatcher $automation,
    ) {}

    /** Issue (or return the existing) badge for an active occupancy. */
    public function issueForOccupancy(UnitOccupancy $occupancy): Badge
    {
        $existing = Badge::withoutEstateScope()->where('occupancy_id', $occupancy->id)->first();
        if ($existing) {
            return $existing;
        }

        $badge = new Badge([
            'estate_id' => $occupancy->estate_id,
            'occupancy_id' => $occupancy->id,
            'user_id' => $occupancy->user_id,
            'token_seed' => $this->tokens->newSeed(),
            'status' => 'ACTIVE',
            'issued_at' => now(),
            'rotated_at' => now(),
            'token_rotates_at' => now()->addSeconds(self::TTL_SECONDS),
        ]);
        $badge->save();

        $badge->token_hash = $this->tokens->hash($this->tokens->tokenFor($badge));
        $badge->save();

        $this->audit->write(
            action: 'badge.issued',
            estateId: $badge->estate_id,
            actorId: null,
            actorKind: 'system',
            subjectType: 'badge',
            subjectId: $badge->id,
            payload: ['occupancy_id' => $occupancy->id],
        );

        $this->automation->dispatch(new BadgeIssued($badge->estate_id, [
            'badge_id' => $badge->id, 'occupancy_id' => $occupancy->id,
        ]));

        return $badge;
    }

    /**
     * Rotate the token. Respects the 24h floor unless forced (the scheduled daily
     * rotation forces it). A client rotate inside the floor returns the current
     * token unchanged so churn cannot outrun rotation (badge.md 3.4).
     */
    public function rotate(Badge $badge, bool $force = false): Badge
    {
        if (! $badge->isActive()) {
            return $badge;
        }

        if (! $force && $badge->rotated_at && $badge->rotated_at->copy()->addSeconds(self::TTL_SECONDS)->isFuture()) {
            return $badge;
        }

        $badge->prev_token_hash = $badge->token_hash; // overlap grace
        $badge->rotated_at = now();
        $badge->token_rotates_at = now()->addSeconds(self::TTL_SECONDS);
        $badge->token_hash = $this->tokens->hash($this->tokens->tokenFor($badge));
        $badge->save();

        $this->audit->write(
            action: 'badge.rotated',
            estateId: $badge->estate_id,
            actorId: null,
            actorKind: 'system',
            subjectType: 'badge',
            subjectId: $badge->id,
            payload: ['badge_id' => $badge->id],
        );

        $this->automation->dispatch(new BadgeRotated($badge->estate_id, ['badge_id' => $badge->id]));

        return $badge;
    }

    /**
     * Revoke instantly: clear the seed and both lookup hashes so every past token
     * (current and overlap-grace) fails HMAC verification (badge.md 4).
     */
    public function revoke(Badge $badge, ?int $causeOccupancyId = null): void
    {
        if ($badge->status === 'REVOKED') {
            return;
        }

        $badge->status = 'REVOKED';
        $badge->token_seed = null;
        $badge->token_hash = null;
        $badge->prev_token_hash = null;
        $badge->save();

        $this->audit->write(
            action: 'badge.revoked',
            estateId: $badge->estate_id,
            actorId: null,
            actorKind: 'system',
            subjectType: 'badge',
            subjectId: $badge->id,
            payload: ['badge_id' => $badge->id, 'occupancy_id' => $causeOccupancyId ?? $badge->occupancy_id],
        );

        $this->automation->dispatch(new BadgeRevoked($badge->estate_id, [
            'badge_id' => $badge->id, 'occupancy_id' => $causeOccupancyId ?? $badge->occupancy_id,
        ]));
    }

    /** Revoke every badge bound to a closing/closed occupancy. */
    public function revokeForOccupancy(int $occupancyId): int
    {
        $count = 0;
        $badges = Badge::withoutEstateScope()->where('occupancy_id', $occupancyId)->get();
        foreach ($badges as $badge) {
            $this->revoke($badge, $occupancyId);
            $count++;
        }

        return $count;
    }

    /**
     * Public verification (badge.md 3.3). Matches the current or overlap-grace
     * token; returns the public subset only, or null for invalid/expired/revoked.
     *
     * @return array{status:string, first_name:string, estate:string, badge:Badge}|null
     */
    public function verifyPublic(string $token): ?array
    {
        if (! str_starts_with($token, BadgeTokenService::PREFIX.'_')) {
            return null;
        }

        $hash = $this->tokens->hash($token);

        $badge = Badge::withoutEstateScope()
            ->where(function ($q) use ($hash) {
                $q->where('token_hash', $hash)->orWhere('prev_token_hash', $hash);
            })
            ->first();

        if (! $badge || ! $badge->isActive()) {
            return null;
        }

        // Recompute the live token and constant-time compare so a stale lookup row
        // cannot be replayed after a seed change.
        $current = $this->tokens->tokenFor($badge);
        $prevMatches = $badge->prev_token_hash !== null && hash_equals($badge->prev_token_hash, $hash);
        if (! hash_equals($this->tokens->hash($current), $hash) && ! $prevMatches) {
            return null;
        }

        $user = $badge->user;
        $estate = \App\Modules\Core\Models\Estate::find($badge->estate_id);

        return [
            'status' => 'ACTIVE',
            'first_name' => $user ? explode(' ', trim($user->name))[0] : 'Resident',
            'estate' => $estate?->name ?? '',
            'badge' => $badge,
        ];
    }

    /** The authenticated /me/badge payload (badge.md 3.1). */
    public function present(Badge $badge): array
    {
        $token = $this->tokens->tokenFor($badge);
        $occupancy = UnitOccupancy::withoutEstateScope()->with('unit')->find($badge->occupancy_id);
        $estate = \App\Modules\Core\Models\Estate::find($badge->estate_id);
        $user = $badge->user;
        $unit = $occupancy?->unit;
        $generatedAt = now();

        return [
            'badge_id' => $badge->id,
            'occupancy_id' => $badge->occupancy_id,
            'name' => $user?->name,
            'first_name' => $user ? explode(' ', trim($user->name))[0] : null,
            'photo_url' => $badge->photo_path ? URL::temporarySignedRoute(
                'badge.photo', now()->addMinutes(5), ['badge' => $badge->id]
            ) : null,
            'role' => $occupancy?->role,
            'unit' => $unit ? ['id' => $unit->id, 'label' => $unit->label, 'block' => $unit->block, 'floor' => $unit->floor] : null,
            'estate' => $estate ? ['id' => $estate->id, 'name' => $estate->name] : null,
            'status' => $badge->status,
            'token' => $token,
            'verify_url' => $token ? url('/v/'.$token) : null,
            'token_rotates_at' => $badge->token_rotates_at?->toIso8601String(),
            'issued_at' => $badge->issued_at?->toIso8601String(),
            'freshness' => [
                'generated_at' => $generatedAt->toIso8601String(),
                'ttl_seconds' => self::TTL_SECONDS,
            ],
            'display' => [
                'brightness_boost' => true,
                'liveness' => $badge->isActive(),
            ],
        ];
    }
}
