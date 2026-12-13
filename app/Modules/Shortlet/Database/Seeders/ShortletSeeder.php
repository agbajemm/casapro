<?php

namespace App\Modules\Shortlet\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\RateCalendar;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Seams\LevyBilling;
use App\Modules\Shortlet\Services\ProvisioningService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\Support\DemoPhone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Demo data (B5.md): an approved shortlet listing on 7B with a rate calendar, the
 * seeded Lola Shittu booking upgraded to a real booking row over the Phase 0
 * occupancy shell and checked in (provisioned gate code, STAYER badge, WiFi
 * card), one checked-out booking with a revocation sweep, a host-unit levy, and a
 * turnover ticket. Idempotent and a no-op if harbor-point is absent.
 */
class ShortletSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '7B')->first();
        if (! $unit) {
            return;
        }

        $manager = User::where('email', 'manager@harborpoint.test')->first();
        $lola = User::where('email', 'stayer@harborpoint.test')->first();

        $listing = ShortletListing::firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit->id],
            [
                'title' => '2-bed serviced apartment, 7B',
                'description' => 'Furnished, self check-in, ocean-facing.',
                'base_rate_kobo' => 8_500_000,
                'min_nights' => 2,
                'house_rules' => 'No parties. No smoking indoors. Quiet hours 22:00 to 07:00.',
                'house_rules_version' => 1,
                'status' => 'approved',
                'approved_at' => now(),
                'created_by' => $manager?->id,
            ],
        );

        // Rate calendar for the next 14 nights.
        for ($i = 0; $i < 14; $i++) {
            $date = Carbon::tomorrow()->addDays($i)->toDateString();
            RateCalendar::updateOrCreate(
                ['estate_id' => $estate->id, 'listing_id' => $listing->id, 'date' => $date],
                ['nightly_rate_kobo' => 9_500_000, 'available' => true, 'min_nights' => 2],
            );
        }

        $this->upgradeLolaBooking($estate, $listing, $unit, $lola);
        $this->checkedOutBooking($estate, $listing, $unit);
    }

    private function upgradeLolaBooking(Estate $estate, ShortletListing $listing, Unit $unit, ?User $lola): void
    {
        if (! $lola) {
            return;
        }

        $occupancy = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estate->id)->where('unit_id', $unit->id)
            ->where('user_id', $lola->id)->where('role', 'shortlet_guest')->first();
        if (! $occupancy) {
            return;
        }

        $checkIn = Carbon::parse($occupancy->starts_at)->startOfDay();
        $checkOut = Carbon::parse($occupancy->ends_at)->startOfDay();
        $nights = max(1, $checkIn->diffInDays($checkOut));

        $booking = Booking::firstOrCreate(
            ['estate_id' => $estate->id, 'occupancy_id' => $occupancy->id],
            [
                'listing_id' => $listing->id,
                'unit_id' => $unit->id,
                'stayer_user_id' => $lola->id,
                'stayer_name' => $lola->name,
                'stayer_email' => $lola->email,
                'stayer_phone' => DemoPhone::make(7),
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'nights' => $nights,
                'guests' => 2,
                'nightly_rate_kobo' => 9_500_000,
                'subtotal_kobo' => 9_500_000 * $nights,
                'levy_per_night_kobo' => 500_000,
                'levy_total_kobo' => 500_000 * $nights,
                'status' => 'confirmed',
                'verification_state' => 'verified',
                'direct_link_token' => Str::random(48),
            ],
        );

        app(LevyBilling::class)->billHostUnitLevy(
            $estate->id, $unit->id, $booking->id, 500_000, $nights, 500_000 * $nights,
        );

        if ($booking->status === 'confirmed') {
            app(ProvisioningService::class)->checkIn($booking);
        }
    }

    private function checkedOutBooking(Estate $estate, ShortletListing $listing, Unit $unit): void
    {
        $guest = User::firstOrCreate(
            ['email' => 'prior-stayer@harborpoint.test'],
            ['name' => 'Prior Stayer', 'password' => Str::random(32), 'locale' => 'en'],
        );
        $estate->members()->syncWithoutDetaching([$guest->id => ['role' => 'stayer', 'status' => 'active']]);

        $checkIn = Carbon::now()->subDays(6)->startOfDay();
        $checkOut = Carbon::now()->subDays(3)->startOfDay();

        $existing = Booking::withoutEstateScope()
            ->where('estate_id', $estate->id)->where('stayer_user_id', $guest->id)->first();
        if ($existing) {
            return;
        }

        $occupancy = UnitOccupancy::create([
            'estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $guest->id,
            'role' => 'shortlet_guest', 'status' => 'active',
            'starts_at' => $checkIn, 'ends_at' => $checkOut,
        ]);

        $booking = Booking::create([
            'estate_id' => $estate->id, 'listing_id' => $listing->id, 'unit_id' => $unit->id,
            'occupancy_id' => $occupancy->id, 'stayer_user_id' => $guest->id,
            'stayer_name' => $guest->name, 'stayer_email' => $guest->email,
            'check_in' => $checkIn->toDateString(), 'check_out' => $checkOut->toDateString(),
            'nights' => 3, 'guests' => 1, 'nightly_rate_kobo' => 9_000_000,
            'subtotal_kobo' => 27_000_000, 'levy_per_night_kobo' => 500_000, 'levy_total_kobo' => 1_500_000,
            'status' => 'confirmed', 'verification_state' => 'verified',
            'direct_link_token' => Str::random(48),
        ]);

        $provisioning = app(ProvisioningService::class);
        $provisioning->checkIn($booking);
        $provisioning->checkout($booking->fresh());
    }
}
