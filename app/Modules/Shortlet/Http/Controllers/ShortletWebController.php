<?php

namespace App\Modules\Shortlet\Http\Controllers;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Services\ProvisioningService;
use App\Modules\Shortlet\Support\Access;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Web (Inertia) mounts for the M10 Shortlet screens. Data mirrors the tenant-scoped
 * /api/v1/shortlet endpoints; the acting estate resolves from the caller's active
 * membership and every read is object-level scoped (managers see the estate,
 * owners see their own units; a stayer sees only their own booking).
 */
class ShortletWebController
{
    public function listings(Request $request, TenantContext $tenant): Response
    {
        $estate = $this->actingEstate($request, $tenant);
        if (! $estate) {
            return Inertia::render('Shortlet/Listings', ['listings' => []]);
        }

        $query = ShortletListing::query()->orderByDesc('id');
        if (! Access::manages($request->user(), $estate->id)) {
            $query->whereIn('unit_id', $this->ownedUnitIds($request, $estate->id));
        }

        return Inertia::render('Shortlet/Listings', [
            'listings' => $query->get()->map(fn (ShortletListing $l) => [
                'id' => $l->id,
                'unit_id' => $l->unit_id,
                'title' => $l->title,
                'status' => $l->status,
                'base_rate_kobo' => (int) $l->base_rate_kobo,
                'min_nights' => (int) $l->min_nights,
            ])->all(),
        ]);
    }

    public function bookings(Request $request, TenantContext $tenant): Response
    {
        $estate = $this->actingEstate($request, $tenant);
        if (! $estate) {
            return Inertia::render('Shortlet/Bookings', ['bookings' => []]);
        }

        $query = Booking::query()->orderByDesc('id');
        if (! Access::manages($request->user(), $estate->id)) {
            $query->whereIn('unit_id', $this->ownedUnitIds($request, $estate->id));
        }

        return Inertia::render('Shortlet/Bookings', [
            'bookings' => $query->get()->map(fn (Booking $b) => [
                'id' => $b->id,
                'unit_id' => $b->unit_id,
                'stayer_name' => $b->stayer_name,
                'status' => $b->status,
                'check_in' => $b->check_in->toDateString(),
                'check_out' => $b->check_out->toDateString(),
                'nights' => (int) $b->nights,
                'verification_state' => $b->verification_state,
            ])->all(),
        ]);
    }

    public function stayWelcome(Request $request, int $booking, ProvisioningService $provisioning, TenantContext $tenant): Response
    {
        $model = Booking::withoutEstateScope()->findOrFail($booking);
        $estate = Estate::findOrFail($model->estate_id);
        $tenant->set($estate);

        // The stayer sees only their own booking; a manager may view it too.
        $user = $request->user();
        if ($model->stayer_user_id !== $user->id && ! Access::manages($user, $model->estate_id)) {
            abort(403);
        }

        return Inertia::render('Shortlet/StayWelcome', [
            'booking' => [
                'id' => $model->id,
                'status' => $model->status,
                'check_in' => $model->check_in->toDateString(),
                'check_out' => $model->check_out->toDateString(),
                'verification_state' => $model->verification_state,
            ],
            'provisioning' => $provisioning->stayerProvisioning($model),
            'estateName' => $estate->name,
        ]);
    }

    private function actingEstate(Request $request, TenantContext $tenant)
    {
        $estate = $request->user()->estates()->wherePivot('status', 'active')->first();
        if ($estate) {
            $tenant->set($estate);
        }

        return $estate;
    }

    /** @return array<int,int> */
    private function ownedUnitIds(Request $request, int $estateId): array
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('user_id', $request->user()->id)
            ->whereIn('role', Access::OWNER_ROLES)
            ->where('status', 'active')
            ->pluck('unit_id')->all();
    }
}
