<?php

namespace App\Modules\Shortlet\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Shortlet\Http\Requests\RejectListingRequest;
use App\Modules\Shortlet\Http\Requests\StoreListingRequest;
use App\Modules\Shortlet\Http\Requests\UpdateListingRequest;
use App\Modules\Shortlet\Http\Requests\UpdateRatesRequest;
use App\Modules\Shortlet\Models\RateCalendar;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Support\Access;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Shortlet listings + rate calendar (shortlet.md M10). */
class ShortletListingController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', ShortletListing::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = ShortletListing::query()->orderByDesc('id');

        // Owner sees own units only; manager sees all estate listings.
        if (! Access::manages($request->user())) {
            $query->whereIn('unit_id', $this->ownedUnitIds($request));
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (ShortletListing $l) => $this->summary($l),
        );
    }

    public function store(StoreListingRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', ShortletListing::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        // Owner opt-in: re-check the caller owns the unit (managers may create too).
        if (! Access::managesOrOwnsUnit($request->user(), $data['unit_id'])) {
            return $this->error('forbidden', 'You do not own this unit.', [], 403);
        }

        $listing = ShortletListing::create([
            'unit_id' => $data['unit_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'base_rate_kobo' => $data['base_rate_kobo'],
            'min_nights' => $data['min_nights'] ?? 1,
            'house_rules' => $data['house_rules'] ?? null,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return $this->data($this->detail($listing), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($listing));
    }

    public function update(UpdateListingRequest $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->allows($request, 'update', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if (! in_array($listing->status, ['draft', 'approved'], true)) {
            return $this->error('conflict', 'Listing is not editable in its current state.', [], 409);
        }

        $listing->fill($request->validated());
        if ($request->has('house_rules') && $listing->isDirty('house_rules')) {
            $listing->house_rules_version = (int) $listing->house_rules_version + 1;
        }
        $listing->save();

        return $this->data($this->detail($listing));
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->allows($request, 'submit', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $listing->forceFill(['status' => 'pending_approval', 'submitted_at' => now()])->save();

        return $this->data($this->detail($listing));
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->allows($request, 'moderate', $listing)) {
            return $this->error('forbidden', 'Manager only.', [], 403);
        }

        $listing->forceFill(['status' => 'approved', 'approved_at' => now(), 'rejection_reason' => null])->save();

        return $this->data($this->detail($listing));
    }

    public function reject(RejectListingRequest $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->allows($request, 'moderate', $listing)) {
            return $this->error('forbidden', 'Manager only.', [], 403);
        }

        $listing->forceFill(['status' => 'rejected', 'rejection_reason' => $request->validated()['reason']])->save();

        return $this->data($this->detail($listing));
    }

    public function rates(Request $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Shortlet\Policies\RateCalendarPolicy::class, 'view', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $rows = $listing->rates()
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->orderBy('date')->get();

        return $this->data($rows->map(fn (RateCalendar $r) => [
            'date' => $r->date->toDateString(),
            'nightly_rate_kobo' => (int) $r->nightly_rate_kobo,
            'available' => (bool) $r->available,
            'min_nights' => $r->min_nights,
        ])->all());
    }

    public function setRates(UpdateRatesRequest $request, int $id): JsonResponse
    {
        $listing = ShortletListing::find($id);
        if (! $listing) {
            return $this->error('not_found', 'Listing not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Shortlet\Policies\RateCalendarPolicy::class, 'update', $listing)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $cursor = Carbon::parse($data['from'])->startOfDay();
        $end = Carbon::parse($data['to'])->startOfDay();
        $count = 0;

        while ($cursor->lte($end)) {
            RateCalendar::updateOrCreate(
                ['estate_id' => $listing->estate_id, 'listing_id' => $listing->id, 'date' => $cursor->toDateString()],
                ['nightly_rate_kobo' => $data['nightly_rate_kobo'], 'available' => $data['available'], 'min_nights' => $data['min_nights'] ?? null],
            );
            $count++;
            $cursor->addDay();
        }

        return $this->data(['updated_nights' => $count, 'listing_id' => $listing->id]);
    }

    private function ownedUnitIds(Request $request): array
    {
        return \App\Modules\Identity\Models\UnitOccupancy::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('role', Access::OWNER_ROLES)
            ->where('status', 'active')
            ->pluck('unit_id')->all();
    }

    private function summary(ShortletListing $l): array
    {
        return [
            'id' => $l->id,
            'unit_id' => $l->unit_id,
            'title' => $l->title,
            'status' => $l->status,
            'approval_state' => $l->status,
            'base_rate_kobo' => (int) $l->base_rate_kobo,
            'min_nights' => (int) $l->min_nights,
            'created_at' => $l->created_at?->toIso8601String(),
        ];
    }

    private function detail(ShortletListing $l): array
    {
        return $this->summary($l) + [
            'description' => $l->description,
            'house_rules' => $l->house_rules,
            'house_rules_version' => (int) $l->house_rules_version,
            'rejection_reason' => $l->rejection_reason,
        ];
    }
}
