<?php

namespace App\Modules\Shortlet\Seams;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Seams\Support\ResolvesSeamActor;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Services\WifiCredentialService;
use App\Modules\Wifi\Services\WifiService;
use Illuminate\Support\Str;

/**
 * Real WifiCardIssuer over B3 WiFi (integration adapter). Issues a stayer-scoped
 * credential (occupancy-bound + expires_at) on the unit's guest network through
 * the B3 WifiCredentialService, which holds the encrypted password. B5 never stores
 * the plaintext: the card is reference-only and the QR carries no password until
 * the audited reveal. The credential retires at checkout via the occupancy.
 */
class WifiCardIssuerAdapter implements WifiCardIssuer
{
    use ResolvesSeamActor;

    public function __construct(private WifiCredentialService $credentials) {}

    public function issueCard(int $estateId, int $unitId, string $expiresAt): array
    {
        $network = $this->resolveGuestNetwork($estateId, $unitId);
        $occupancyId = $this->resolveStayOccupancyId($estateId, $unitId);

        $credential = $this->credentials->create(
            $this->seamActor($estateId),
            $network,
            Str::password(16),
            null,
            null,
            $occupancyId,
            $expiresAt,
        );

        return [
            'ssid' => $network->ssid,
            // The stayer reveals the password through the audited B3 reveal keyed
            // on the credential id; B5 hands the reference through as the token.
            'reveal_token' => (string) $credential->id,
            'reference' => 'wc_'.$credential->id,
            // No password in the QR until reveal (SECURITY.md 5, reveal boundary).
            'wifi_qr' => WifiService::qr($network->ssid, $network->security_type),
            'expires_at' => $expiresAt,
        ];
    }

    public function expire(int $estateId, string $reference): void
    {
        $id = $this->idFromReference($reference);
        if ($id === null) {
            return;
        }

        $credential = WifiCredential::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->find($id);

        if ($credential && $credential->occupancy_id) {
            $this->credentials->retireForOccupancy((int) $credential->occupancy_id);
        }
    }

    /** A unit-scoped guest network, reusing an estate guest network or seeding one. */
    private function resolveGuestNetwork(int $estateId, int $unitId): WifiNetwork
    {
        $network = WifiNetwork::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('scope', 'unit')
            ->where('scope_id', $unitId)
            ->first();

        if ($network) {
            return $network;
        }

        $estate = Estate::find($estateId);
        $prefix = $estate?->name ? Str::slug($estate->name) : 'estate';

        return WifiNetwork::create([
            'estate_id' => $estateId,
            'scope' => 'unit',
            'scope_id' => $unitId,
            'ssid' => $prefix.'-stay-'.$unitId,
            'security_type' => 'WPA2',
            'sharing_rule' => 'none',
        ]);
    }

    private function resolveStayOccupancyId(int $estateId, int $unitId): ?int
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('unit_id', $unitId)
            ->where('role', 'shortlet_guest')
            ->where('status', 'active')
            ->latest('id')
            ->value('id');
    }
}
