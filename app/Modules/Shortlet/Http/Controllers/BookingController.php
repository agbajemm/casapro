<?php

namespace App\Modules\Shortlet\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Shortlet\Http\Requests\CancelBookingRequest;
use App\Modules\Shortlet\Http\Requests\StoreBookingRequest;
use App\Modules\Shortlet\Http\Requests\VerifyStayerRequest;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Services\BookingService;
use App\Modules\Shortlet\Services\ProvisioningService;
use App\Modules\Shortlet\Services\StayerIdentityService;
use App\Modules\Shortlet\Support\Access;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Bookings, check-in provisioning, checkout sweep, identity review (shortlet.md). */
class BookingController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Booking::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Booking::query()->orderByDesc('id')
            ->when($request->query('listing'), fn ($q, $v) => $q->where('listing_id', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v));

        if (! Access::manages($request->user())) {
            $query->whereIn('unit_id', $this->ownedUnitIds($request));
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Booking $b) => $this->summary($b),
        );
    }

    public function store(StoreBookingRequest $request, BookingService $service): JsonResponse
    {
        $data = $request->validated();
        $listing = ShortletListing::find($data['listing_id']);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->allows($request, 'create', Booking::class) || ! Access::managesOrOwnsUnit($request->user(), $listing->unit_id)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if ($listing->status !== 'approved') {
            return $this->error('conflict', 'Listing is not approved for bookings.', [], 409);
        }

        $booking = $service->create($listing, $data, $request->user());

        return $this->data($this->detail($booking) + ['direct_link' => $service->directLink($booking)], ['idempotent_replay' => false], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Owner/manager read returns credential references only; code is never
        // re-returned here after check-in (reveal boundary, SEC-P2-11).
        $payload = $this->detail($booking);
        if ($booking->status === 'checked_in' || $booking->status === 'checked_out') {
            $payload['provisioning'] = app(ProvisioningService::class)->storedProvisioning($booking);
        }

        return $this->data($payload);
    }

    public function checkIn(Request $request, int $id, ProvisioningService $service): JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }
        if (! $this->allows($request, 'checkIn', $booking)) {
            return $this->error('forbidden', 'Manager or owning owner only.', [], 403);
        }
        if (! in_array($booking->status, ['confirmed', 'checked_in'], true)) {
            return $this->error('conflict', 'Booking cannot be checked in from its current state.', [], 409);
        }

        $result = $service->checkIn($booking);

        return $this->data([
            'booking_id' => $booking->id,
            'status' => 'checked_in',
            'checked_in_at' => $booking->fresh()->checked_in_at?->toIso8601String(),
            'provisioning' => $result['payload'],
        ], ['idempotent_replay' => $result['replayed']]);
    }

    public function checkout(Request $request, int $id, ProvisioningService $service): JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }
        if (! $this->allows($request, 'checkout', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if (! in_array($booking->status, ['checked_in', 'checked_out'], true)) {
            return $this->error('conflict', 'Booking is not checked in.', [], 409);
        }

        $result = $service->checkout($booking);

        return $this->data([
            'booking_id' => $booking->id,
            'status' => 'checked_out',
            'turnover' => $result['turnover'],
        ], ['idempotent_replay' => $result['replayed']]);
    }

    public function cancel(CancelBookingRequest $request, int $id): JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }
        if (! $this->allows($request, 'cancel', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if ($booking->status !== 'confirmed') {
            return $this->error('conflict', 'Only a confirmed booking can be cancelled before check-in.', [], 409);
        }

        $booking->forceFill(['status' => 'cancelled', 'cancel_reason' => $request->validated()['reason']])->save();

        return $this->data(['booking_id' => $booking->id, 'status' => 'cancelled']);
    }

    public function identity(Request $request, int $id): JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Shortlet\Policies\StayerProfilePolicy::class, 'view', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $profile = $booking->profile;

        return $this->data([
            'booking_id' => $booking->id,
            'verification_state' => $booking->verification_state,
            'id_type' => $profile?->id_type,
            'driver' => $profile?->driver,
            'driver_reference' => $profile?->driver_reference,
            'has_id_media' => (bool) $profile?->id_media_path,
            'has_selfie' => (bool) $profile?->selfie_media_path,
        ]);
    }

    public function verify(VerifyStayerRequest $request, int $id, StayerIdentityService $service): JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Shortlet\Policies\StayerProfilePolicy::class, 'verify', $booking)) {
            return $this->error('forbidden', 'Manager only.', [], 403);
        }

        $service->setVerification($booking, $request->user(), $request->validated()['verification_state']);

        return $this->data(['booking_id' => $booking->id, 'verification_state' => $booking->fresh()->verification_state]);
    }

    private function ownedUnitIds(Request $request): array
    {
        return \App\Modules\Identity\Models\UnitOccupancy::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('role', Access::OWNER_ROLES)
            ->where('status', 'active')
            ->pluck('unit_id')->all();
    }

    private function summary(Booking $b): array
    {
        return [
            'id' => $b->id,
            'listing_id' => $b->listing_id,
            'unit_id' => $b->unit_id,
            'status' => $b->status,
            'check_in' => $b->check_in->toDateString(),
            'check_out' => $b->check_out->toDateString(),
            'nights' => (int) $b->nights,
            'verification_state' => $b->verification_state,
        ];
    }

    private function detail(Booking $b): array
    {
        return $this->summary($b) + [
            'stayer_name' => $b->stayer_name,
            'guests' => (int) $b->guests,
            'subtotal_kobo' => (int) $b->subtotal_kobo,
            'levy_per_night_kobo' => (int) $b->levy_per_night_kobo,
            'levy_total_kobo' => (int) $b->levy_total_kobo,
            'created_at' => $b->created_at?->toIso8601String(),
        ];
    }
}
