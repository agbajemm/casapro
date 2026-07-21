<?php

namespace App\Modules\Deposits\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Models\DepositDeduction;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Deposits\Models\InspectionPhoto;
use App\Modules\Identity\Models\Unit;
use App\Modules\Shortlet\Models\Booking;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Demo data (B5.md): a held deposit, an itemized deduction with evidence photos,
 * a paired move-in/move-out inspection set, and one pending refund awaiting
 * approval (the deposit sits held with a positive refundable balance). Idempotent.
 */
class DepositsSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '7B')->first();
        $lola = User::where('email', 'stayer@harborpoint.test')->first();
        $manager = User::where('email', 'manager@harborpoint.test')->first();
        if (! $unit) {
            return;
        }

        $booking = $lola
            ? Booking::withoutEstateScope()->where('estate_id', $estate->id)->where('stayer_user_id', $lola->id)->first()
            : null;

        $deposit = Deposit::firstOrCreate(
            ['estate_id' => $estate->id, 'booking_id' => $booking?->id, 'occupancy_id' => null],
            [
                'status' => 'held',
                'currency' => 'NGN',
                'required_kobo' => 15_000_000,
                'collected_kobo' => 15_000_000,
                'held_kobo' => 15_000_000,
                'deducted_kobo' => 0,
                'refunded_kobo' => 0,
                'collected_at' => now()->subDays(5),
                'held_at' => now()->subDays(5),
                'created_by' => $manager?->id,
            ],
        );

        // Paired move-in / move-out inspection set with room photos.
        $moveIn = Inspection::firstOrCreate(
            ['estate_id' => $estate->id, 'booking_id' => $booking?->id, 'unit_id' => $unit->id, 'kind' => 'move_in'],
            ['status' => 'completed', 'completed_at' => now()->subDays(5), 'created_by' => $manager?->id],
        );
        $moveOut = Inspection::firstOrCreate(
            ['estate_id' => $estate->id, 'booking_id' => $booking?->id, 'unit_id' => $unit->id, 'kind' => 'move_out'],
            ['status' => 'completed', 'completed_at' => now()->subDay(), 'created_by' => $manager?->id],
        );

        foreach (['living_room', 'kitchen'] as $room) {
            $this->photo($estate->id, $moveIn->id, $room, now()->subDays(5));
            $this->photo($estate->id, $moveOut->id, $room, now()->subDay());
        }

        // One itemized deduction with evidence; keeps the held invariant.
        if ($deposit->deductions()->count() === 0) {
            DepositDeduction::create([
                'estate_id' => $estate->id,
                'deposit_id' => $deposit->id,
                'inspection_id' => $moveOut->id,
                'reason' => 'Broken glass table, living room',
                'amount_kobo' => 4_500_000,
                'evidence' => [
                    ['path' => 'estates/'.$estate->id.'/deposits/'.$deposit->id.'/dmg_01.jpg', 'kind' => 'photo'],
                    ['path' => 'estates/'.$estate->id.'/deposits/'.$deposit->id.'/dmg_02.jpg', 'kind' => 'photo'],
                ],
                'created_by' => $manager?->id,
            ]);
            $deposit->forceFill(['deducted_kobo' => 4_500_000])->save();
        }
    }

    private function photo(int $estateId, int $inspectionId, string $room, \DateTimeInterface $at): void
    {
        InspectionPhoto::firstOrCreate(
            ['estate_id' => $estateId, 'inspection_id' => $inspectionId, 'room' => $room],
            ['path' => 'estates/'.$estateId.'/inspections/'.$inspectionId.'/'.$room.'.jpg', 'captured_at' => $at],
        );
    }
}
