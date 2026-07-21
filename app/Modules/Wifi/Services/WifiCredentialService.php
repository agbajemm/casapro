<?php

namespace App\Modules\Wifi\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Wifi\Events\WifiCredentialRevealed;
use App\Modules\Wifi\Events\WifiCredentialRotated;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiCredentialView;
use App\Modules\Wifi\Models\WifiNetwork;

/**
 * WiFi credential lifecycle and reveal (wifi.md 2.2, 3.4, 4, SECURITY.md 8A.5).
 * Passwords are encrypted at rest; plaintext is disclosed only through the audited
 * reveal, which writes a wifi_credential_views row plus an append-only audit row
 * on every call. Rotation issues a new version and retires the prior.
 */
class WifiCredentialService
{
    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $automation,
    ) {}

    public function create(User $actor, WifiNetwork $network, string $password, ?string $from = null, ?string $to = null, ?int $occupancyId = null, ?string $expiresAt = null): WifiCredential
    {
        $version = (int) WifiCredential::withoutEstateScope()
            ->where('network_id', $network->id)->max('version') + 1;

        $due = $network->rotation_interval_days
            ? now()->addDays($network->rotation_interval_days)
            : null;

        return WifiCredential::create([
            'estate_id' => $network->estate_id,
            'network_id' => $network->id,
            'version' => $version,
            'password' => $password,
            'status' => 'active',
            'effective_from' => $from ?? now(),
            'effective_to' => $to,
            'rotation_due_at' => $due,
            'occupancy_id' => $occupancyId,
            'expires_at' => $expiresAt,
            'created_by' => $actor->id,
        ]);
    }

    /** Rotate: retire the active version, issue a new one (wifi.md 3.5). */
    public function rotate(User $actor, WifiNetwork $network, ?string $password = null): array
    {
        $previous = $network->activeCredential();
        if ($previous) {
            $previous->status = 'retired';
            $previous->save();
        }

        $new = $this->create(
            $actor,
            $network,
            $password ?? \Illuminate\Support\Str::password(16),
        );

        if ($network->rotation_interval_days) {
            $network->rotation_due_at = now()->addDays($network->rotation_interval_days);
            $network->save();
        }

        $this->audit->write(
            action: 'wifi.credential_rotated',
            estateId: $network->estate_id,
            actorId: $actor->id,
            subjectType: 'wifi_credential',
            subjectId: $new->id,
            payload: ['network_id' => $network->id, 'version' => $new->version],
        );

        $this->automation->dispatch(new WifiCredentialRotated($network->estate_id, [
            'network_id' => $network->id, 'credential_id' => $new->id,
        ]));

        return ['new' => $new, 'previous' => $previous];
    }

    /**
     * Audited reveal. Writes a view row and an audit_logs row on every call.
     *
     * @return array{credential_id:int, ssid:string, password:string, wifi_qr_full:string, revealed_at:string}
     */
    public function reveal(User $viewer, WifiCredential $credential, bool $steppedUp): array
    {
        $network = $credential->network;

        WifiCredentialView::create([
            'estate_id' => $credential->estate_id,
            'credential_id' => $credential->id,
            'network_id' => $credential->network_id,
            'viewer_id' => $viewer->id,
            'scope' => $network?->scope ?? 'unknown',
            'stepped_up' => $steppedUp,
            'revealed_at' => now(),
        ]);

        $this->audit->write(
            action: 'wifi.credential_revealed',
            estateId: $credential->estate_id,
            actorId: $viewer->id,
            subjectType: 'wifi_credential',
            subjectId: $credential->id,
            payload: ['network_id' => $credential->network_id, 'scope' => $network?->scope, 'stepped_up' => $steppedUp],
        );

        $this->automation->dispatch(new WifiCredentialRevealed($credential->estate_id, [
            'credential_id' => $credential->id, 'viewer_id' => $viewer->id, 'scope' => $network?->scope,
        ]));

        return [
            'credential_id' => $credential->id,
            'ssid' => $network?->ssid ?? '',
            'password' => $credential->password,
            'wifi_qr_full' => WifiService::qr($network?->ssid ?? '', $network?->security_type ?? 'WPA2', $credential->password),
            'revealed_at' => now()->toIso8601String(),
        ];
    }

    /** Retire stayer/unit-scoped credential visibility on occupancy close/checkout. */
    public function retireForOccupancy(int $occupancyId): int
    {
        $count = 0;
        $credentials = WifiCredential::withoutEstateScope()
            ->where('occupancy_id', $occupancyId)
            ->where('status', 'active')
            ->get();

        foreach ($credentials as $credential) {
            $credential->status = 'expired';
            $credential->expires_at = $credential->expires_at ?? now();
            $credential->save();

            $this->audit->write(
                action: 'wifi.credential_retired',
                estateId: $credential->estate_id,
                actorId: null,
                actorKind: 'system',
                subjectType: 'wifi_credential',
                subjectId: $credential->id,
                payload: ['cause' => 'occupancy_closed', 'occupancy_id' => $occupancyId],
            );
            $count++;
        }

        return $count;
    }
}
