<?php

namespace App\Modules\Utilities\Http\Controllers;

use App\Modules\Billing\Support\Access;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Utilities\Http\Requests\StoreMeterRequest;
use App\Modules\Utilities\Http\Requests\UpdateAlertThresholdRequest;
use App\Modules\Utilities\Http\Requests\UpdateMeterRequest;
use App\Modules\Utilities\Models\Meter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeterController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Meter::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Meter::query()->orderByDesc('id');
        foreach (['unit_id' => 'unit_id', 'type' => 'type', 'status' => 'status'] as $param => $col) {
            if ($request->filled($param)) {
                $query->where($col, $request->input($param));
            }
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Meter $m) => $this->summary($m),
        );
    }

    public function store(StoreMeterRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Meter::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $meter = Meter::create($request->validated());

        return $this->data($this->detail($meter), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $meter = Meter::find($id);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($meter));
    }

    public function update(UpdateMeterRequest $request, int $id): JsonResponse
    {
        $meter = Meter::find($id);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $meter->update($request->validated());

        return $this->data($this->detail($meter));
    }

    public function own(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewOwn', Meter::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $unitIds = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', Access::estateId())
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->pluck('unit_id')->all() ?: [0];

        return $this->paginated(
            Meter::query()->whereIn('unit_id', $unitIds)->orderByDesc('id')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Meter $m) => $this->summary($m),
        );
    }

    public function alertThreshold(Request $request, int $id): JsonResponse
    {
        $meter = Meter::find($id);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data(['meter_id' => $meter->id, 'low_balance_kobo' => (int) $meter->low_balance_kobo]);
    }

    public function setAlertThreshold(UpdateAlertThresholdRequest $request, int $id): JsonResponse
    {
        $meter = Meter::find($id);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $meter->forceFill(['low_balance_kobo' => $request->validated()['low_balance_kobo']])->save();

        return $this->data(['meter_id' => $meter->id, 'low_balance_kobo' => (int) $meter->low_balance_kobo]);
    }

    private function summary(Meter $m): array
    {
        return [
            'id' => $m->id,
            'unit_id' => $m->unit_id,
            'type' => $m->type,
            'meter_number' => $m->meter_number,
            'label' => $m->label,
            'status' => $m->status,
            'balance' => (int) $m->balance,
        ];
    }

    private function detail(Meter $m): array
    {
        $last = $m->latestReading();

        return $this->summary($m) + [
            'tariff_kobo' => (int) $m->tariff_kobo,
            'low_balance_kobo' => (int) $m->low_balance_kobo,
            'last_reading' => $last ? [
                'value' => (float) $last->value,
                'read_at' => $last->read_at?->toIso8601String(),
            ] : null,
        ];
    }
}
