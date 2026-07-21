<?php

namespace App\Modules\Tours\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Shortlet\Support\Access;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use App\Modules\Tours\Http\Requests\DeclineTourRequest;
use App\Modules\Tours\Http\Requests\ScheduleTourRequest;
use App\Modules\Tours\Http\Requests\UnitAvailabilityRequest;
use App\Modules\Tours\Http\Requests\UpdateSlotsRequest;
use App\Modules\Tours\Http\Requests\UpdateTourPageRequest;
use App\Modules\Tours\Models\TourPage;
use App\Modules\Tours\Models\TourRequest;
use App\Modules\Tours\Models\TourSlot;
use App\Modules\Tours\Models\TourUnitAvailability;
use App\Modules\Tours\Policies\TourPagePolicy;
use App\Modules\Tours\Policies\TourRequestPolicy;
use App\Modules\Tours\Policies\TourSlotPolicy;
use App\Modules\Tours\Services\TourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Manager tour surface: page config, availability, slots, inbox, scheduling (tours.md). */
class TourManagerController extends ApiController
{
    use HandlesModuleAuth;

    public function page(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, TourPagePolicy::class, 'view')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $page = TourPage::firstOrCreate([], ['published' => false, 'concierge_enabled' => true]);

        return $this->data($this->pagePayload($page));
    }

    public function updatePage(UpdateTourPageRequest $request): JsonResponse
    {
        if (! $this->policyAllows($request, TourPagePolicy::class, 'update')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $page = TourPage::firstOrCreate([], ['published' => false, 'concierge_enabled' => true]);
        $page->fill($request->validated())->save();

        return $this->data($this->pagePayload($page->fresh()));
    }

    public function setAvailability(UnitAvailabilityRequest $request, int $unit): JsonResponse
    {
        if (! $this->policyAllows($request, TourPagePolicy::class, 'update')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $row = TourUnitAvailability::updateOrCreate(
            ['estate_id' => Access::estateId(), 'unit_id' => $unit],
            ['available' => $data['available'], 'asking_rent_kobo' => $data['asking_rent_kobo'] ?? null, 'asking_period' => $data['asking_period'] ?? null],
        );

        return $this->data(['unit_id' => $row->unit_id, 'available' => (bool) $row->available]);
    }

    public function slots(Request $request, TourService $service): JsonResponse
    {
        if (! $this->policyAllows($request, TourSlotPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($service->slots(
            \App\Modules\Core\Models\Estate::find(Access::estateId()),
            $request->query('from'), $request->query('to'),
        ));
    }

    public function setSlots(UpdateSlotsRequest $request): JsonResponse
    {
        if (! $this->policyAllows($request, TourSlotPolicy::class, 'update')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $created = 0;
        foreach ($request->validated()['slots'] as $slot) {
            TourSlot::updateOrCreate(
                ['estate_id' => Access::estateId(), 'date' => $slot['date'], 'window' => $slot['window']],
                ['capacity' => $slot['capacity'], 'active' => true],
            );
            $created++;
        }

        return $this->data(['slots_set' => $created]);
    }

    public function requests(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, TourRequestPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = TourRequest::query()->orderByDesc('id')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v));

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (TourRequest $r) => $this->requestSummary($r),
        );
    }

    public function showRequest(Request $request, int $id): JsonResponse
    {
        $tr = TourRequest::find($id);
        if (! $tr) {
            return $this->error('not_found', 'Request not found.', [], 404);
        }
        if (! $this->policyAllows($request, TourRequestPolicy::class, 'view')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->requestSummary($tr) + [
            'name' => $tr->name,
            'email' => $tr->email,
            'phone' => $tr->phone,
            'message' => $tr->message,
            'preferred_dates' => $tr->preferred_dates,
            'source' => $tr->source,
        ]);
    }

    public function schedule(ScheduleTourRequest $request, int $id, TourService $service): JsonResponse
    {
        $tr = TourRequest::find($id);
        if (! $tr) {
            return $this->error('not_found', 'Request not found.', [], 404);
        }
        if (! $this->policyAllows($request, TourRequestPolicy::class, 'schedule')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if ($tr->status === 'scheduled') {
            return $this->error('conflict', 'Request is already scheduled.', [], 409);
        }

        return $this->data($service->schedule($tr, $request->validated()));
    }

    public function decline(DeclineTourRequest $request, int $id): JsonResponse
    {
        $tr = TourRequest::find($id);
        if (! $tr) {
            return $this->error('not_found', 'Request not found.', [], 404);
        }
        if (! $this->policyAllows($request, TourRequestPolicy::class, 'decline')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $tr->forceFill(['status' => 'declined', 'decline_reason' => $request->validated()['reason']])->save();

        return $this->data(['request_id' => $tr->id, 'status' => 'declined']);
    }

    private function pagePayload(TourPage $page): array
    {
        return [
            'published' => (bool) $page->published,
            'blurb' => $page->blurb,
            'gallery' => $page->gallery ?? [],
            'amenities' => $page->amenities ?? [],
            'virtual_tours' => $page->virtual_tours ?? [],
            'contact' => $page->contact ?? [],
            'concierge_enabled' => (bool) $page->concierge_enabled,
        ];
    }

    private function requestSummary(TourRequest $r): array
    {
        return [
            'id' => $r->id,
            'reference' => $r->reference,
            'status' => $r->status,
            'unit_id' => $r->unit_id,
            'visit_date' => $r->visit_date?->toDateString(),
            'visit_window' => $r->visit_window,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }
}
