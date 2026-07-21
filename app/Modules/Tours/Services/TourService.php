<?php

namespace App\Modules\Tours\Services;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\Unit;
use App\Modules\Shortlet\Seams\GateCodeMinter;
use App\Modules\Tours\Events\TourRequestCreated;
use App\Modules\Tours\Events\TourRequestScheduled;
use App\Modules\Tours\Models\TourPage;
use App\Modules\Tours\Models\TourRequest;
use App\Modules\Tours\Models\TourSlot;
use App\Modules\Tours\Models\TourUnitAvailability;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Public tour page, requests, and scheduling (tours.md M13). The public surface
 * exposes a strict allowlisted subset (no occupancy/owner/internal data); tour
 * requests return an opaque reference and never echo PII; scheduling issues a
 * single-use gate pre-clearance code through the Access seam.
 */
class TourService
{
    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
        private GateCodeMinter $gate,
    ) {}

    /** Public page payload, or null if the estate has not opted in (404). */
    public function publicPage(Estate $estate): ?array
    {
        $page = TourPage::withoutEstateScope()->where('estate_id', $estate->id)->first();

        if (! $page || ! $page->published) {
            return null;
        }

        return [
            'estate' => [
                'slug' => $estate->slug,
                'name' => $estate->name,
                'type' => $estate->type,
                'accent' => $estate->branding['accent'] ?? '#C9A961',
            ],
            'gallery' => $page->gallery ?? [],
            'amenities' => $page->amenities ?? [],
            'available_units' => $this->publicUnits($estate),
            'virtual_tours' => $page->virtual_tours ?? [],
            'concierge_enabled' => (bool) $page->concierge_enabled,
        ];
    }

    /** @return array<int,array<string,mixed>> Public unit subset only. */
    public function publicUnits(Estate $estate): array
    {
        $rows = TourUnitAvailability::withoutEstateScope()
            ->where('estate_id', $estate->id)
            ->where('available', true)
            ->get();

        return $rows->map(function (TourUnitAvailability $a) {
            $unit = Unit::withoutEstateScope()->find($a->unit_id);

            return [
                'id' => $a->unit_id,
                'label' => $unit?->label,
                'bedrooms' => $unit?->type,
                'floor' => $unit?->floor,
                'asking_rent_kobo' => $a->asking_rent_kobo,
                'asking_period' => $a->asking_period,
            ];
        })->all();
    }

    /**
     * Create a tour request. The honeypot silent-drops bots before any write.
     *
     * @param  array<string,mixed>  $data
     * @return array{dropped:bool, reference?:string}
     */
    public function createRequest(Estate $estate, array $data): array
    {
        // Honeypot: any non-empty company_website is a bot. Silent drop.
        if (filled($data['company_website'] ?? null)) {
            return ['dropped' => true];
        }

        $request = TourRequest::withoutEstateScope()->create([
            'estate_id' => $estate->id,
            'reference' => $this->reference(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'unit_id' => $data['unit_id'] ?? null,
            'preferred_dates' => $data['preferred_dates'] ?? [],
            'message' => $data['message'] ?? null,
            'source' => $data['source'] ?? 'form',
            'status' => 'new',
        ]);

        $this->dispatcher->dispatch(new TourRequestCreated($estate->id, [
            'request_id' => $request->id, 'source' => $request->source,
        ]));

        return ['dropped' => false, 'reference' => $request->reference];
    }

    /**
     * Schedule a request and mint a single-use gate pre-clearance code (Access).
     *
     * @param  array{slot_id?:int, visit_date:string, visit_window:string}  $data
     */
    public function schedule(TourRequest $request, array $data): array
    {
        return DB::transaction(function () use ($request, $data) {
            [$startHour] = explode('-', $data['visit_window']);
            $visitDate = Carbon::parse($data['visit_date']);
            $windowStart = Carbon::parse($data['visit_date'].' '.$startHour)->subMinutes(15);
            $windowEnd = $windowStart->copy()->addHours(1)->addMinutes(30);

            $pre = $this->gate->mintTourPreclearance(
                $request->estate_id, $request->unit_id,
                $windowStart->toIso8601String(), $windowEnd->toIso8601String(),
            );

            $request->forceFill([
                'status' => 'scheduled',
                'slot_id' => $data['slot_id'] ?? null,
                'visit_date' => $visitDate->toDateString(),
                'visit_window' => $data['visit_window'],
                'preclearance_ref' => $pre['reference'],
            ])->save();

            $this->audit->write(
                action: 'tour.request_scheduled',
                estateId: $request->estate_id,
                actorId: auth()->id(),
                subjectType: TourRequest::class,
                subjectId: $request->id,
                payload: ['preclearance_ref' => $pre['reference'], 'visit_date' => $visitDate->toDateString()],
            );

            $this->dispatcher->dispatch(new TourRequestScheduled($request->estate_id, [
                'request_id' => $request->id, 'preclearance_ref' => $pre['reference'],
            ]));

            return [
                'request_id' => $request->id,
                'status' => 'scheduled',
                'visit_date' => $visitDate->toDateString(),
                'visit_window' => $data['visit_window'],
                'gate_preclearance' => [
                    'code' => $pre['code'],
                    'qr_token' => $pre['qr_token'],
                    'purpose' => 'tour',
                    'window_start' => $pre['window_start'],
                    'window_end' => $pre['window_end'],
                    'max_uses' => $pre['max_uses'],
                ],
            ];
        });
    }

    public function slots(Estate $estate, ?string $from, ?string $to): array
    {
        $query = TourSlot::where('active', true);
        if ($from) {
            $query->whereDate('date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('date', '<=', $to);
        }

        return $query->orderBy('date')->get()->map(fn (TourSlot $s) => [
            'id' => $s->id,
            'date' => $s->date->toDateString(),
            'window' => $s->window,
            'capacity' => $s->capacity,
        ])->all();
    }

    private function reference(): string
    {
        do {
            $ref = 'TR-'.random_int(1000, 9999);
        } while (TourRequest::withoutEstateScope()->where('reference', $ref)->exists());

        return $ref;
    }
}
