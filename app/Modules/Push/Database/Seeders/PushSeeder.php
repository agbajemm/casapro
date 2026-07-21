<?php

namespace App\Modules\Push\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Models\PushHeldItem;
use Illuminate\Database\Seeder;

/**
 * Demo dataset for the push rail (B9.md Seeds). Registers devices for the seeded
 * residents and the stayer across mixed platforms, seeds a spread of
 * push_deliveries (sent, delivered, held-for-quiet-hours, pruned-token) for the HQ
 * deliverability panel, and per-category preference rows including one user in
 * quiet hours (Ngozi) and one with generic previews (Femi). Idempotent and a
 * no-op if the harbor-point base is absent. Wiring into the root DatabaseSeeder is
 * requested in docs/qa/REQUESTS.md (that file is orchestrator-owned).
 */
class PushSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        $chidinma = User::where('email', 'resident1@harborpoint.test')->first();
        $femi = User::where('email', 'resident2@harborpoint.test')->first();
        $ngozi = User::where('email', 'resident3@harborpoint.test')->first();
        $lola = User::where('email', 'stayer@harborpoint.test')->first();

        if (! $chidinma || ! $femi || ! $ngozi || ! $lola) {
            return;
        }

        // Devices (mixed platforms), keyed by stable install id for rotation safety.
        $chidinmaAndroid = $this->device($chidinma, 'chidinma-pixel', 'android', 'Pixel 7', 'ff-live-android-1');
        $this->device($chidinma, 'chidinma-ipad', 'ios', 'iPad Air', 'ff-live-ios-1');
        $femiAndroid = $this->device($femi, 'femi-tecno', 'android', 'Tecno CH9', 'ff-live-android-2');
        $lolaIphone = $this->device($lola, 'lola-iphone', 'ios', 'iPhone 14', 'ff-live-ios-2');
        // Ngozi has a stale device whose token was pruned (see the pruned row below).

        // Preferences: Ngozi is in quiet hours; Femi previews are generic.
        $this->preferences($ngozi, quietHours: [
            'enabled' => true, 'start' => '22:00', 'end' => '07:00', 'timezone' => 'Africa/Lagos',
        ]);
        $this->preferences($femi, previewLevel: 'generic');
        $this->preferences($chidinma);
        $this->preferences($lola);

        // Delivery history: a spread of statuses for the HQ panel.
        $this->delivery($estate->id, $chidinma->id, $chidinmaAndroid->id, 'access', PushDelivery::STATUS_SENT, 'Guest at the gate', 'gate-arrival-55210', '/access/gate-logs/55210', 1800, daysAgo: 1);
        $this->delivery($estate->id, $chidinma->id, $chidinmaAndroid->id, 'money', PushDelivery::STATUS_DELIVERED, 'Payment receipt ready', 'receipt-88', '/money/receipts/88', null, daysAgo: 1);
        $this->delivery($estate->id, $femi->id, $femiAndroid->id, 'community', PushDelivery::STATUS_SENT, 'General', 'channel-5', '/community/channels/5', 3600, daysAgo: 2);
        $this->delivery($estate->id, $lola->id, $lolaIphone->id, 'stay', PushDelivery::STATUS_SENT, 'Booking confirmed', 'booking-42', '/stay/42', null, daysAgo: 3);

        // A held-for-quiet-hours item for Ngozi (in her quiet window), with its
        // matching held-queue row for the morning summary demo.
        $this->delivery($estate->id, $ngozi->id, null, 'operations', PushDelivery::STATUS_HELD, 'Ticket update', 'ticket-33', '/operations/tickets/33', null, daysAgo: 0);
        PushHeldItem::firstOrCreate(
            ['user_id' => $ngozi->id, 'collapse_key' => 'ticket-33', 'released_at' => null],
            [
                'estate_id' => $estate->id,
                'category' => 'operations',
                'notification_id' => 'seed-held-ticket-33',
                'title' => 'Ticket update',
                'body' => 'Your ticket is now in progress.',
                'route' => '/operations/tickets/33',
                'held_at' => now()->subHours(6),
            ],
        );

        // A pruned token row (Ngozi's stale device, provider reported unregistered).
        $this->delivery($estate->id, $ngozi->id, null, 'access', PushDelivery::STATUS_PRUNED, null, null, null, null, daysAgo: 4, providerError: 'token_unregistered');
    }

    private function device(User $user, string $installId, string $platform, string $model, string $token): UserDevice
    {
        // forceFill so the additive device_install_id column persists (B1's model
        // does not list it in $fillable); firstOrNew keeps the seed idempotent.
        $device = UserDevice::firstOrNew(['user_id' => $user->id, 'device_install_id' => $installId]);

        $device->forceFill([
            'device_install_id' => $installId,
            'fcm_token' => $token,
            'platform' => $platform,
            'model' => $model,
            'app_version' => '1.4.0',
            'last_seen_at' => now()->subHours(2),
        ])->save();

        return $device;
    }

    private function preferences(User $user, ?array $quietHours = null, string $previewLevel = 'sender'): void
    {
        $pref = NotificationPreference::firstOrCreate(
            ['user_id' => $user->id, 'estate_id' => null],
            NotificationPreference::defaults(),
        );

        $categories = $pref->categories ?? [];
        foreach (['access', 'money', 'community', 'operations', 'stay', 'announcements'] as $category) {
            $categories[$category] = array_merge($categories[$category] ?? [], ['push' => true]);
        }

        $pref->forceFill([
            'categories' => $categories,
            'quiet_hours' => $quietHours ?? $pref->quiet_hours,
            'preview_level' => $previewLevel,
        ])->save();
    }

    private function delivery(int $estateId, int $userId, ?int $deviceId, string $category, string $status, ?string $title, ?string $collapseKey, ?string $route, ?int $ttl, int $daysAgo, ?string $providerError = null): void
    {
        PushDelivery::firstOrCreate(
            [
                'user_id' => $userId,
                'category' => $category,
                'status' => $status,
                'collapse_key' => $collapseKey,
            ],
            [
                'estate_id' => $estateId,
                'user_device_id' => $deviceId,
                'notification_id' => 'seed-'.$category.'-'.$status,
                'title' => $title,
                'body' => null,
                'route' => $route,
                'ttl' => $ttl,
                'provider_error' => $providerError,
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ],
        );
    }
}
