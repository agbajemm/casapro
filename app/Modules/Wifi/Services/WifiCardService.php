<?php

namespace App\Modules\Wifi\Services;

use App\Models\User;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;

/**
 * The Connectivity Card (wifi.md 2.3, 3.3). Resolves the caller's in-scope
 * networks from their active occupancies. The card carries the WiFi QR string but
 * never the plaintext password (has_password / can_reveal gate the reveal-on-hold
 * affordance). Stayer cards carry expires_at and render visually expired at
 * checkout.
 */
class WifiCardService
{
    /**
     * @return array<int,array<string,mixed>>
     */
    public function cardsFor(User $user): array
    {
        $occupancies = UnitOccupancy::withoutEstateScope()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get();

        if ($occupancies->isEmpty()) {
            return [];
        }

        $estateIds = $occupancies->pluck('estate_id')->unique()->all();
        $unitIds = $occupancies->pluck('unit_id')->filter()->unique()->all();
        $buildingIds = Unit::withoutEstateScope()->whereIn('id', $unitIds)->pluck('building_id')->filter()->unique()->all();

        $networks = WifiNetwork::withoutEstateScope()
            ->whereIn('estate_id', $estateIds)
            ->where(function ($q) use ($unitIds, $buildingIds) {
                $q->where('scope', 'estate')
                    ->orWhere('scope', 'amenity')
                    ->orWhere(fn ($q2) => $q2->where('scope', 'unit')->whereIn('scope_id', $unitIds ?: [0]))
                    ->orWhere(fn ($q2) => $q2->where('scope', 'building')->whereIn('scope_id', $buildingIds ?: [0]));
            })
            ->get();

        $cards = [];
        foreach ($networks as $network) {
            $credential = WifiCredential::withoutEstateScope()
                ->where('network_id', $network->id)
                ->orderByDesc('version')
                ->first();

            $ownUnit = $network->scope === 'unit' && in_array($network->scope_id, $unitIds, true);
            $expired = $credential?->isExpired() ?? false;

            $cards[] = [
                'network_id' => $network->id,
                'scope' => $network->scope,
                'ssid' => $network->ssid,
                'security_type' => $network->security_type,
                'has_password' => $credential !== null,
                'instructions_html' => $network->instructions_html,
                'wifi_qr' => WifiService::qr($network->ssid, $network->security_type),
                'credential_id' => $credential?->id,
                'expires_at' => $credential?->expires_at?->toIso8601String(),
                'status' => $expired ? 'expired' : 'active',
                'can_reveal' => $credential !== null && ! $expired,
                'own_unit' => $ownUnit,
                'can_rotate' => false,
            ];
        }

        return $cards;
    }
}
