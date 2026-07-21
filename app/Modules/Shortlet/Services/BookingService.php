<?php

namespace App\Modules\Shortlet\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Events\ShortletBookingCreated;
use App\Modules\Shortlet\Events\ShortletLevyBilled;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Seams\LevyBilling;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates shortlet bookings (shortlet.md M10). Levy is computed server-side in
 * kobo and billed to the host unit through the B2 Billing seam; a bounded
 * shortlet_guest occupancy is opened so the stayer OTP flow can bind
 * stay:{occupancy_id} at check-in.
 */
class BookingService
{
    /** Fallback estate shortlet levy per booked night (kobo) when unset. */
    private const DEFAULT_LEVY_PER_NIGHT_KOBO = 500000;

    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
        private LevyBilling $levyBilling,
    ) {}

    /**
     * @param  array<string,mixed>  $data  validated booking payload
     */
    public function create(ShortletListing $listing, array $data, User $actor): Booking
    {
        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out'])->startOfDay();
        $nights = max(1, $checkIn->diffInDays($checkOut));

        $nightlyRate = (int) ($data['nightly_rate_kobo'] ?? $listing->base_rate_kobo);
        $subtotal = $nightlyRate * $nights;

        $estate = Estate::find($listing->estate_id);
        $levyPerNight = $this->levyPerNight($estate);
        $levyTotal = $levyPerNight * $nights;

        return DB::transaction(function () use (
            $listing, $data, $actor, $checkIn, $checkOut, $nights,
            $nightlyRate, $subtotal, $levyPerNight, $levyTotal
        ) {
            $stayer = $this->resolveStayerUser($listing->estate_id, $data);

            $occupancy = UnitOccupancy::create([
                'estate_id' => $listing->estate_id,
                'unit_id' => $listing->unit_id,
                'user_id' => $stayer->id,
                'role' => 'shortlet_guest',
                'status' => 'active',
                'starts_at' => $checkIn->copy()->setTime(14, 0),
                'ends_at' => $checkOut->copy()->setTime(11, 0),
            ]);

            $booking = Booking::create([
                'estate_id' => $listing->estate_id,
                'listing_id' => $listing->id,
                'unit_id' => $listing->unit_id,
                'occupancy_id' => $occupancy->id,
                'stayer_user_id' => $stayer->id,
                'stayer_name' => $data['stayer_name'],
                'stayer_email' => $data['stayer_email'],
                'stayer_phone' => $data['stayer_phone'] ?? null,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'nights' => $nights,
                'guests' => (int) ($data['guests'] ?? 1),
                'nightly_rate_kobo' => $nightlyRate,
                'subtotal_kobo' => $subtotal,
                'levy_per_night_kobo' => $levyPerNight,
                'levy_total_kobo' => $levyTotal,
                'status' => 'confirmed',
                'verification_state' => 'not_started',
                'direct_link_token' => Str::random(48),
                'created_by' => $actor->id,
            ]);

            // Levy billed to the host unit through B2 Billing (kobo, server-side).
            $this->levyBilling->billHostUnitLevy(
                $listing->estate_id, $listing->unit_id, $booking->id,
                $levyPerNight, $nights, $levyTotal,
            );

            $this->audit->write(
                action: 'shortlet.booking_created',
                estateId: $listing->estate_id,
                actorId: $actor->id,
                subjectType: Booking::class,
                subjectId: $booking->id,
                payload: ['unit_id' => $listing->unit_id, 'nights' => $nights, 'levy_total_kobo' => $levyTotal],
            );

            $this->dispatcher->dispatch(new ShortletBookingCreated($listing->estate_id, [
                'booking_id' => $booking->id, 'unit_id' => $listing->unit_id,
                'nights' => $nights, 'levy_total_kobo' => $levyTotal,
            ]));

            $this->dispatcher->dispatch(new ShortletLevyBilled($listing->estate_id, [
                'booking_id' => $booking->id, 'unit_id' => $listing->unit_id,
                'levy_per_night_kobo' => $levyPerNight, 'levy_total_kobo' => $levyTotal,
            ]));

            return $booking;
        });
    }

    public function directLink(Booking $booking): string
    {
        return rtrim((string) config('app.url'), '/').'/stay/'.$booking->id.'?s='.$booking->direct_link_token;
    }

    private function levyPerNight(?Estate $estate): int
    {
        $settings = $estate?->settings ?? [];

        return (int) ($settings['shortlet_levy_per_night_kobo'] ?? self::DEFAULT_LEVY_PER_NIGHT_KOBO);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function resolveStayerUser(int $estateId, array $data): User
    {
        $user = User::firstOrCreate(
            ['email' => $data['stayer_email']],
            ['name' => $data['stayer_name'], 'password' => Str::random(32), 'locale' => 'en'],
        );

        // Membership pivot so ResolveEstate + Access recognize the stayer.
        $estate = Estate::find($estateId);
        $estate?->members()->syncWithoutDetaching([
            $user->id => ['role' => 'stayer', 'status' => 'active'],
        ]);

        // Spatie role is best-effort: the estate_user pivot role is what Access
        // and ResolveEstate key off. Skip quietly if the role is not provisioned.
        try {
            $registrar = app(PermissionRegistrar::class);
            $registrar->setPermissionsTeamId($estateId);
            if (\Spatie\Permission\Models\Role::where('name', 'stayer')->where('team_id', $estateId)->exists()
                && ! $user->hasRole('stayer')) {
                $user->assignRole('stayer');
            }
        } catch (\Throwable) {
            // no-op: membership pivot is authoritative for authorization.
        }

        return $user;
    }
}
