<?php

namespace App\Modules\Deliveries\Services;

use App\Models\User;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Deliveries\Models\DeliverySetting;

/**
 * Per-estate delivery settings (deliveries.md 3.7). auto_release_to_staff is a
 * per-resident standing policy: residents add their own occupancy ids; the manager
 * toggle only enables the capability estate-wide, never a guard default. Settings
 * changes are audited.
 */
class DeliverySettingService
{
    public function __construct(private AuditWriter $audit) {}

    public function resolve(int $estateId): DeliverySetting
    {
        return DeliverySetting::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId],
            DeliverySetting::defaults(),
        );
    }

    /**
     * @param  array<string,mixed>  $data
     */
    public function update(User $actor, int $estateId, array $data): DeliverySetting
    {
        $setting = $this->resolve($estateId);

        $setting->fill(array_filter([
            'custody_enabled' => $data['custody_enabled'] ?? null,
            'food_priority_window_minutes' => $data['food_priority_window_minutes'] ?? null,
            'auto_release_to_staff' => $data['auto_release_to_staff'] ?? null,
            'locker_mode' => $data['locker_mode'] ?? null,
        ], fn ($v) => $v !== null));
        $setting->save();

        $this->audit->write(
            action: 'delivery.settings_updated',
            estateId: $estateId,
            actorId: $actor->id,
            subjectType: 'delivery_setting',
            subjectId: $setting->id,
            payload: ['locker_mode' => $setting->locker_mode, 'custody_enabled' => $setting->custody_enabled],
        );

        return $setting;
    }

    /**
     * M15 consumes M1 occupancy.closed: a closed occupant is dropped from every
     * auto_release_to_staff policy so it can no longer be a handover receiver
     * (deliveries.md 4). Defense in depth: the badge check already denies a closed
     * occupancy at handover.
     */
    public function dropClosedOccupant(int $occupancyId): int
    {
        $count = 0;
        $settings = DeliverySetting::withoutEstateScope()->get();

        foreach ($settings as $setting) {
            $policy = $setting->auto_release_to_staff ?? [];
            $ids = $policy['occupancy_ids'] ?? [];
            if (in_array($occupancyId, $ids, true)) {
                $policy['occupancy_ids'] = array_values(array_filter($ids, fn ($id) => $id !== $occupancyId));
                $setting->auto_release_to_staff = $policy;
                $setting->save();
                $count++;
            }
        }

        return $count;
    }
}
