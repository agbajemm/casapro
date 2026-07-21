<?php

namespace App\Modules\Amenities\Http\Controllers;

use App\Modules\Amenities\Http\Requests\StoreAmenityRequest;
use App\Modules\Amenities\Http\Requests\UpdateAmenityRequest;
use App\Modules\Amenities\Http\Requests\UpdateRulesRequest;
use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\AmenityRule;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Policies\AmenityRulePolicy;
use App\Modules\Amenities\Services\AvailabilityService;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Amenity registry, rules, availability and usage report (amenities.md). Members read
 * the registry and availability; management creates amenities, sets rules and runs the
 * usage report. Every action names its Policy (checklist item 20).
 */
class AmenityController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Amenity::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Amenity::query()
            ->with('rule')
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->string('kind')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('name');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Amenity $a) => $this->summary($a),
        );
    }

    public function store(StoreAmenityRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Amenity::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $amenity = Amenity::create([
            'estate_id' => app(TenantContext::class)->id(),
            'name' => $data['name'],
            'kind' => $data['kind'] ?? 'other',
            'description' => $data['description'] ?? null,
            'location' => $data['location'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        return $this->data($this->detail($amenity), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $amenity = Amenity::with('rule')->find($id);

        if (! $amenity) {
            return $this->error('not_found', 'Amenity not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $amenity)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($amenity));
    }

    public function update(UpdateAmenityRequest $request, int $id): JsonResponse
    {
        $amenity = Amenity::find($id);

        if (! $amenity) {
            return $this->error('not_found', 'Amenity not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $amenity)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $amenity->fill($request->validated())->save();

        return $this->data($this->detail($amenity->refresh()));
    }

    public function rules(Request $request, int $id): JsonResponse
    {
        $amenity = Amenity::with('rule')->find($id);

        if (! $amenity) {
            return $this->error('not_found', 'Amenity not found.', [], 404);
        }

        if (! $this->policyAllows($request, AmenityRulePolicy::class, 'view')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->presentRule($amenity));
    }

    public function updateRules(UpdateRulesRequest $request, int $id): JsonResponse
    {
        $amenity = Amenity::find($id);

        if (! $amenity) {
            return $this->error('not_found', 'Amenity not found.', [], 404);
        }

        if (! $this->policyAllows($request, AmenityRulePolicy::class, 'update')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $rule = AmenityRule::updateOrCreate(
            ['estate_id' => $amenity->estate_id, 'amenity_id' => $amenity->id],
            [
                'capacity' => $data['capacity'],
                'slot_length_minutes' => $data['slot_length_minutes'],
                'quiet_from' => $data['quiet_from'] ?? null,
                'quiet_to' => $data['quiet_to'] ?? null,
                'open_from' => $data['open_from'] ?? null,
                'open_to' => $data['open_to'] ?? null,
                'fee_kobo' => (int) ($data['fee_kobo'] ?? 0),
                'deposit_kobo' => (int) ($data['deposit_kobo'] ?? 0),
                'cancel_notice_minutes' => (int) ($data['cancel_notice_minutes'] ?? 1440),
                'partial_refund_percent' => (int) ($data['partial_refund_percent'] ?? 50),
            ],
        );

        return $this->data($this->presentRule($amenity->setRelation('rule', $rule)));
    }

    public function availability(Request $request, int $id, AvailabilityService $availability): JsonResponse
    {
        $amenity = Amenity::with('rule')->find($id);

        if (! $amenity) {
            return $this->error('not_found', 'Amenity not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $amenity)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $payload = $availability->forAmenity(
            $amenity,
            $request->string('from')->toString() ?: null,
            $request->string('to')->toString() ?: null,
        );

        return $this->data($payload);
    }

    public function usageReport(Request $request): JsonResponse|StreamedResponse
    {
        if (! $this->allows($request, 'report', Amenity::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $from = $request->filled('from') ? \Illuminate\Support\Carbon::parse($request->string('from')) : now()->subMonth();
        $to = $request->filled('to') ? \Illuminate\Support\Carbon::parse($request->string('to')) : now();

        $query = Reservation::query()
            ->whereIn('status', ['confirmed', 'checked_in', 'cancelled'])
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<=', $to)
            ->when($request->filled('amenity_id'), fn ($q) => $q->where('amenity_id', $request->integer('amenity_id')));

        $rows = $query->get();

        $byAmenity = [];
        foreach ($rows as $r) {
            $key = (int) $r->amenity_id;
            $byAmenity[$key] ??= ['amenity_id' => $key, 'bookings' => 0, 'check_ins' => 0, 'cancellations' => 0, 'guests' => 0];
            if ($r->status === 'cancelled') {
                $byAmenity[$key]['cancellations']++;
            } else {
                $byAmenity[$key]['bookings']++;
                $byAmenity[$key]['guests'] += (int) $r->party_size;
                if ($r->status === 'checked_in') {
                    $byAmenity[$key]['check_ins']++;
                }
            }
        }

        $usage = array_values($byAmenity);

        if ($request->string('format')->toString() === 'csv') {
            return $this->csv($usage, $from, $to);
        }

        return $this->data([
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'usage' => $usage,
        ]);
    }

    /** @param array<int,array<string,mixed>> $usage */
    private function csv(array $usage, \Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to): StreamedResponse
    {
        $filename = 'amenity-usage-'.$from->toDateString().'-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($usage) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['amenity_id', 'bookings', 'check_ins', 'cancellations', 'guests']);
            foreach ($usage as $row) {
                fputcsv($out, [$row['amenity_id'], $row['bookings'], $row['check_ins'], $row['cancellations'], $row['guests']]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function summary(Amenity $a): array
    {
        return [
            'id' => $a->id,
            'name' => $a->name,
            'kind' => $a->kind,
            'location' => $a->location,
            'status' => $a->status,
            'fee_kobo' => (int) ($a->rule->fee_kobo ?? 0),
            'capacity' => (int) ($a->rule->capacity ?? 0),
        ];
    }

    private function detail(Amenity $a): array
    {
        return $this->summary($a) + [
            'description' => $a->description,
            'rules' => $this->ruleArray($a->rule),
        ];
    }

    private function presentRule(Amenity $a): array
    {
        return [
            'amenity_id' => (int) $a->id,
            'rules' => $this->ruleArray($a->rule),
        ];
    }

    private function ruleArray(?AmenityRule $rule): ?array
    {
        if (! $rule) {
            return null;
        }

        return [
            'capacity' => (int) $rule->capacity,
            'slot_length_minutes' => (int) $rule->slot_length_minutes,
            'quiet_hours' => ['from' => $rule->quiet_from, 'to' => $rule->quiet_to],
            'open_hours' => ['from' => $rule->open_from, 'to' => $rule->open_to],
            'fee_kobo' => (int) $rule->fee_kobo,
            'deposit_kobo' => (int) $rule->deposit_kobo,
            'cancel_notice_minutes' => (int) $rule->cancel_notice_minutes,
            'partial_refund_percent' => (int) $rule->partial_refund_percent,
        ];
    }
}
