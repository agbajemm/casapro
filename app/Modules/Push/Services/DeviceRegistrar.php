<?php

namespace App\Modules\Push\Services;

use App\Models\User;
use App\Modules\Core\Models\UserDevice;

/**
 * Owner-enforced device registry semantics for the push rail (push.md Section 3,
 * checklist items 5 and 15). Operates on B1's user_devices model (never rewrites
 * B1's controller); a REQUESTS entry asks Core to route POST /me/devices through
 * this registrar so the endpoint gains upsert-by-install-id and the occupant-only
 * rule. Tested at the service level here regardless of that wiring.
 *
 * Upsert-by-install-id: a physical device carries a stable install id; on FCM
 * onTokenRefresh the client re-registers with the same install id and a new token,
 * and this swaps the token on the existing row instead of creating a duplicate.
 * When no install id is supplied it falls back to B1's (user_id, fcm_token) key.
 *
 * Occupant-only: push targets residents and stayers; staff and admins have no
 * mobile app, so no device row is minted for a non-occupant.
 */
class DeviceRegistrar
{
    /** Estate membership roles that count as occupants (mobile-app users). */
    private const OCCUPANT_ROLES = ['resident', 'stayer', 'diaspora_owner', 'shortlet_guest'];

    public function register(User $user, array $attributes): ?UserDevice
    {
        if (! $this->isOccupant($user)) {
            // Staff/admin have no push; refuse to mint a device row (item 15).
            return null;
        }

        $installId = $attributes['device_install_id'] ?? null;

        $values = [
            'fcm_token' => $attributes['fcm_token'],
            'device_install_id' => $installId,
            'platform' => $attributes['platform'] ?? null,
            'model' => $attributes['model'] ?? null,
            'app_version' => $attributes['app_version'] ?? null,
            'last_seen_at' => now(),
        ];

        // B1's UserDevice model does not list device_install_id in $fillable (it is
        // this module's additive column), so forceFill is used to persist it rather
        // than updateOrCreate, which would silently drop the guarded attribute.
        $device = $installId !== null
            ? UserDevice::firstOrNew(['user_id' => $user->id, 'device_install_id' => $installId])
            : UserDevice::firstOrNew(['user_id' => $user->id, 'fcm_token' => $attributes['fcm_token']]);

        $device->forceFill($values)->save();

        return $device;
    }

    public function isOccupant(User $user): bool
    {
        if ($user->occupancies()->exists()) {
            return true;
        }

        return $user->estates()
            ->wherePivotIn('role', self::OCCUPANT_ROLES)
            ->exists();
    }
}
