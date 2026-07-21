<?php

namespace App\Modules\Wifi\Services;

use App\Modules\Wifi\Models\WifiNetwork;

/** Shared WiFi helpers: the native join QR string and card presentation bits. */
class WifiService
{
    /** Build the WIFI:T:{type};S:{ssid};P:{password};; string iOS/Android join natively. */
    public static function qr(string $ssid, string $securityType, ?string $password = null): string
    {
        $type = strtolower($securityType) === 'nopass' ? 'nopass' : 'WPA';
        $ssidEsc = self::escape($ssid);
        $passEsc = $password !== null ? self::escape($password) : '';

        return "WIFI:T:{$type};S:{$ssidEsc};P:{$passEsc};;";
    }

    /** Escape the reserved characters in the WiFi QR grammar. */
    private static function escape(string $value): string
    {
        return preg_replace('/([\\\\;,:"])/', '\\\\$1', $value) ?? $value;
    }

    public static function presentNetwork(WifiNetwork $network): array
    {
        $active = $network->activeCredential();

        return [
            'id' => $network->id,
            'scope' => $network->scope,
            'scope_id' => $network->scope_id,
            'ssid' => $network->ssid,
            'security_type' => $network->security_type,
            'band' => $network->band,
            'has_password' => $active !== null,
            'instructions_html' => $network->instructions_html,
            'sharing_rule' => $network->sharing_rule,
            'rotation' => [
                'interval_days' => $network->rotation_interval_days,
                'due_at' => $network->rotation_due_at?->toIso8601String(),
            ],
        ];
    }
}
