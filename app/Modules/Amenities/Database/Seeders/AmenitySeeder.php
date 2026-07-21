<?php

namespace App\Modules\Amenities\Database\Seeders;

use App\Models\User;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\AmenityRule;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Models\ReservationPayment;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Payments\Models\Payment;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Idempotent M8 Amenities demo data (firstOrCreate/updateOrCreate). No-ops when no
 * estate exists, so it is safe to run standalone. Not registered in the shared
 * DatabaseSeeder (see REQUESTS): the parent wires it. Seeds a free pool and a paid
 * event hall (both with rules), a booking calendar with one conflict-adjacent slot,
 * and a PAID booking linked to the M4 rail (a B2 Payment + reservation_payments row).
 */
class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::query()->orderBy('id')->first();

        if (! $estate) {
            return; // Nothing to anchor amenities data to.
        }

        app(TenantContext::class)->set($estate);

        $unit = $this->anchorUnit($estate->id);
        $resident = $this->anchorResident($estate);

        $pool = $this->seedPool($estate->id);
        $hall = $this->seedEventHall($estate->id);

        $this->seedFreeCalendar($estate->id, $pool, $unit?->id, $resident?->id);
        $this->seedPaidBooking($estate->id, $hall, $unit?->id, $resident);
    }

    private function anchorUnit(int $estateId): ?Unit
    {
        $building = Building::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'name' => 'Amenities Tower'],
            ['label' => 'A'],
        );

        return Unit::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'building_id' => $building->id, 'label' => 'AMN-1'],
            ['type' => '3br', 'sqm' => 120],
        );
    }

    private function anchorResident(Estate $estate): ?User
    {
        $existing = $estate->members()->wherePivot('status', 'active')->first();

        if ($existing) {
            return $existing;
        }

        $user = User::firstOrCreate(
            ['email' => 'amenities-resident@casapro.seed'],
            ['name' => 'Amenities Resident', 'password' => 'seeded-password-hash', 'locale' => 'en'],
        );

        $estate->members()->syncWithoutDetaching([$user->id => ['role' => 'resident', 'status' => 'active']]);

        return $user;
    }

    private function seedPool(int $estateId): Amenity
    {
        $pool = Amenity::updateOrCreate(
            ['estate_id' => $estateId, 'name' => 'Rooftop Pool'],
            ['kind' => 'pool', 'location' => 'Level 12', 'status' => 'active', 'description' => 'Infinity pool, resident use.'],
        );

        AmenityRule::updateOrCreate(
            ['estate_id' => $estateId, 'amenity_id' => $pool->id],
            [
                'capacity' => 4,
                'slot_length_minutes' => 60,
                'quiet_from' => '22:00',
                'quiet_to' => '06:00',
                'open_from' => '06:00',
                'open_to' => '22:00',
                'fee_kobo' => 0, // free amenity: confirms immediately
                'deposit_kobo' => 0,
                'cancel_notice_minutes' => 120,
                'partial_refund_percent' => 50,
            ],
        );

        return $pool;
    }

    private function seedEventHall(int $estateId): Amenity
    {
        $hall = Amenity::updateOrCreate(
            ['estate_id' => $estateId, 'name' => 'Grand Event Hall'],
            ['kind' => 'hall', 'location' => 'Clubhouse', 'status' => 'active', 'description' => 'Private events, up to 120 guests.'],
        );

        AmenityRule::updateOrCreate(
            ['estate_id' => $estateId, 'amenity_id' => $hall->id],
            [
                'capacity' => 1, // one event per slot
                'slot_length_minutes' => 240,
                'quiet_from' => '23:00',
                'quiet_to' => '08:00',
                'open_from' => '08:00',
                'open_to' => '23:00',
                'fee_kobo' => 5_000_000, // paid amenity: rides the M4 rail
                'deposit_kobo' => 2_000_000, // refundable deposit
                'cancel_notice_minutes' => 1440,
                'partial_refund_percent' => 50,
            ],
        );

        return $hall;
    }

    private function seedFreeCalendar(int $estateId, Amenity $pool, ?int $unitId, ?int $residentId): void
    {
        $base = now()->addDay()->startOfDay()->addHours(9);

        // A confirmed booking and a conflict-adjacent open slot (next hour).
        Reservation::updateOrCreate(
            ['estate_id' => $estateId, 'amenity_id' => $pool->id, 'user_id' => $residentId, 'starts_at' => $base],
            [
                'unit_id' => $unitId,
                'ends_at' => $base->copy()->addHour(),
                'party_size' => 2,
                'status' => 'confirmed',
                'qr_token' => 'amqr_'.Str::lower(Str::random(20)),
            ],
        );
    }

    private function seedPaidBooking(int $estateId, Amenity $hall, ?int $unitId, ?User $resident): void
    {
        $base = now()->addDays(3)->startOfDay()->addHours(18);

        $reservation = Reservation::updateOrCreate(
            ['estate_id' => $estateId, 'amenity_id' => $hall->id, 'user_id' => $resident?->id, 'starts_at' => $base],
            [
                'unit_id' => $unitId,
                'ends_at' => $base->copy()->addHours(4),
                'party_size' => 80,
                'status' => 'pending_payment',
            ],
        );

        // Ride the M4 rail: a B2 Payment (purpose amenity_booking, no unit/invoice) plus
        // the M8 reservation_payments link row for the fee and the refundable deposit.
        $payment = Payment::updateOrCreate(
            ['estate_id' => $estateId, 'reference' => 'amres_seed_'.$reservation->id],
            [
                'unit_id' => null,
                'invoice_id' => null,
                'user_id' => $resident?->id,
                'provider' => config('casapro.features.payments.driver', 'fake'),
                'channel' => 'card',
                'amount' => 5_000_000,
                'status' => 'pending',
                'purpose' => 'amenity_booking',
            ],
        );

        ReservationPayment::updateOrCreate(
            ['estate_id' => $estateId, 'reservation_id' => $reservation->id, 'purpose' => 'fee'],
            ['payment_id' => $payment->id, 'amount' => 5_000_000, 'status' => 'pending'],
        );

        ReservationPayment::updateOrCreate(
            ['estate_id' => $estateId, 'reservation_id' => $reservation->id, 'purpose' => 'deposit'],
            ['payment_id' => $payment->id, 'amount' => 2_000_000, 'status' => 'pending'],
        );
    }
}
