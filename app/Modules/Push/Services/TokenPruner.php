<?php

namespace App\Modules\Push\Services;

use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Models\PushDelivery;

/**
 * Removes a device whose token FCM reports unregistered or invalid (Addendum B B2,
 * checklist item 6). Deletes the user_devices row and logs a pruned row to
 * push_deliveries so the HQ panel can surface token churn. Emits the
 * push.token_pruned observability signal (push.md Section 5).
 */
class TokenPruner
{
    public function prune(UserDevice $device, string $category, ?string $notificationId = null, ?string $collapseKey = null): void
    {
        $userId = $device->user_id;
        $deviceId = $device->id;

        $device->delete();

        PushDelivery::create([
            'estate_id' => null,
            'user_id' => $userId,
            'user_device_id' => $deviceId,
            'notification_id' => $notificationId,
            'category' => $category,
            'collapse_key' => $collapseKey,
            'status' => PushDelivery::STATUS_PRUNED,
            'provider_error' => 'token_unregistered',
        ]);

        event('push.token_pruned', ['user_id' => $userId, 'device_id' => $deviceId]);
    }
}
