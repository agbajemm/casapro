<?php

namespace App\Modules\Deliveries\Database\Seeders;

use App\Models\User;
use App\Modules\Access\Services\AccessCodeService;
use App\Modules\Core\Models\Estate;
use App\Modules\Deliveries\Models\CourierFlag;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryEvent;
use App\Modules\Deliveries\Models\SavedVendor;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * M15 demo data (build order Seeds). One expected delivery with a minted
 * purpose:delivery code, a walk-up in custody, a collected delivery with proof and a
 * full event trail, an aging item sitting past three days, a saved vendor, and a
 * flagged courier. Idempotent; no-ops if the harbor-point base is absent.
 */
class DeliverySeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $unit12A = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '12A')->first();
        $unit07B = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '7B')->first();
        $residentA = User::where('email', 'resident1@harborpoint.test')->first();
        $residentC = User::where('email', 'resident3@harborpoint.test')->first();
        $security = User::where('email', 'security@harborpoint.test')->first();

        if (! $unit12A || ! $unit07B || ! $residentA || ! $security) {
            return;
        }

        $occupancyA = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estate->id)->where('unit_id', $unit12A->id)
            ->where('user_id', $residentA->id)->first();

        // A recurring saved vendor.
        SavedVendor::firstOrCreate(
            ['user_id' => $residentA->id, 'label' => 'Chowdeck lunch'],
            ['default_preference' => 'call_me'],
        );

        // 1. Expected delivery with a real purpose:delivery M2 code.
        $expected = Delivery::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit12A->id, 'vendor' => 'Chowdeck', 'kind' => 'expected'],
            [
                'expected_by_user_id' => $residentA->id,
                'status' => 'expected',
                'description' => 'Jollof and drinks',
                'courier_phone' => '+2348055556666',
                'perishable' => true,
                'drop_preference' => 'call_me',
            ],
        );
        if (! $expected->access_code_id) {
            $code = app(AccessCodeService::class)->mint($residentA, $estate->id, [
                'type' => 'single', 'purpose' => 'delivery', 'unit_id' => $unit12A->id,
                'starts_at' => now()->subMinutes(30), 'ends_at' => now()->addHours(3), 'max_uses' => 1,
            ]);
            $expected->access_code_id = $code->id;
            $expected->save();
            $this->trail($expected, 'expected', $residentA->id);
        }

        // 2. Walk-up currently in custody.
        $walkUp = Delivery::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit12A->id, 'vendor' => 'GIG Logistics', 'kind' => 'walkup'],
            [
                'logged_by_user_id' => $security->id,
                'status' => 'in_custody',
                'courier_name' => 'Musa',
                'courier_phone' => '+2348077778888',
                'description' => 'Boxed parcel',
                'custody_location' => 'Shelf C3',
                'parcel_snap' => ['status' => 'extracted', 'vendor' => 'GIG Logistics', 'tracking' => 'GIG-88213', 'confidence' => 0.91],
                'arrived_at' => now()->subHours(2),
                'custody_at' => now()->subHours(2),
            ],
        );
        $this->trail($walkUp, 'arrived', $security->id);
        $this->trail($walkUp, 'in_custody', $security->id);

        // 3. Aging item: in custody past three days.
        $aging = Delivery::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit07B->id, 'vendor' => 'Jumia', 'kind' => 'walkup'],
            [
                'logged_by_user_id' => $security->id,
                'status' => 'in_custody',
                'courier_name' => 'Dispatch',
                'description' => 'Unclaimed parcel',
                'custody_location' => 'Pigeonhole 12',
                'arrived_at' => now()->subDays(4),
                'custody_at' => now()->subDays(4),
            ],
        );
        $this->trail($aging, 'in_custody', $security->id);

        // 4. Collected delivery with proof and a full trail.
        $collected = Delivery::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit12A->id, 'vendor' => 'Amazon', 'kind' => 'expected'],
            [
                'expected_by_user_id' => $residentA->id,
                'status' => 'collected',
                'description' => 'Electronics',
                'custody_location' => 'Shelf A1',
                'received_occupancy_id' => $occupancyA?->id,
                'received_by_user_id' => $residentA->id,
                'proof_photo_path' => 'estates/'.$estate->id.'/delivery_proof/seed.jpg',
                'arrived_at' => now()->subDay(),
                'custody_at' => now()->subDay(),
                'collected_at' => now()->subHours(20),
            ],
        );
        foreach (['expected', 'arrived', 'in_custody', 'collected'] as $type) {
            $this->trail($collected, $type, $security->id);
        }

        // 5. A flagged courier tied to the M2 watchlist / network flags.
        CourierFlag::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'courier_phone' => '+2348099990000'],
            ['courier_name' => 'Flagged Rider', 'reason' => 'Repeated aggressive conduct at the gate', 'created_by' => $security->id],
        );
    }

    private function trail(Delivery $delivery, string $type, ?int $actorId): void
    {
        DeliveryEvent::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $delivery->estate_id, 'delivery_id' => $delivery->id, 'type' => $type],
            ['actor_user_id' => $actorId],
        );
    }
}
