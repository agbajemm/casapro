<?php

namespace App\Modules\HQ\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\ImpersonationStarted;
use App\Modules\Core\Automation\Events\ImpersonationStopped;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * HQ impersonation (core.md 3.4). Step-up gated at the route. The scoped token
 * acts as the target user but carries impersonated_by so it is never
 * indistinguishable from the target's own session (SEC-P2-02); both edges audit
 * with the real actor.
 */
class ImpersonationService
{
    public function __construct(private AuditWriter $audit) {}

    /**
     * @return array{impersonation_id:string, token:string, estate:Estate, target:User, expires_at:Carbon}
     */
    public function start(User $hqAdmin, int $estateId, int $userId, string $reason): array
    {
        $estate = Estate::findOrFail($estateId);
        $target = User::findOrFail($userId);

        $impersonationId = 'imp_'.Str::random(16);
        $expiresAt = now()->addHour();

        $token = $target->createToken('HQ impersonation', ['*'], $expiresAt);
        $token->accessToken->forceFill([
            'impersonated_by' => $hqAdmin->id,
            'acting_estate_id' => $estateId,
        ])->save();

        $this->audit->write(
            action: 'impersonation.started',
            estateId: $estateId,
            actorId: $hqAdmin->id,
            actorKind: 'hq_admin',
            onBehalfOf: $userId,
            subjectType: 'user',
            subjectId: $userId,
            payload: ['reason' => $reason, 'impersonation_id' => $impersonationId],
        );

        app(AutomationDispatcher::class)->dispatch(new ImpersonationStarted($estateId, [
            'hq_admin_id' => $hqAdmin->id,
            'estate_id' => $estateId,
            'user_id' => $userId,
            'reason' => $reason,
        ]));

        return [
            'impersonation_id' => $impersonationId,
            'token' => $token->plainTextToken,
            'estate' => $estate,
            'target' => $target,
            'expires_at' => $expiresAt,
        ];
    }

    public function stop(User $hqAdmin, int $estateId, int $userId): void
    {
        // Revoke every active impersonation token minted for this target by HQ.
        User::findOrFail($userId)->tokens()
            ->where('impersonated_by', $hqAdmin->id)
            ->delete();

        $this->audit->write(
            action: 'impersonation.stopped',
            estateId: $estateId,
            actorId: $hqAdmin->id,
            actorKind: 'hq_admin',
            onBehalfOf: $userId,
            subjectType: 'user',
            subjectId: $userId,
        );

        app(AutomationDispatcher::class)->dispatch(new ImpersonationStopped($estateId, [
            'hq_admin_id' => $hqAdmin->id,
            'estate_id' => $estateId,
            'user_id' => $userId,
        ]));
    }
}
