<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Ops\Http\Requests\StoreMaintenanceScheduleRequest;
use App\Modules\Ops\Http\Requests\UpdateMaintenanceScheduleRequest;
use App\Modules\Ops\Models\MaintenanceSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Preventive maintenance schedules (ops.md). Facility roles manage. */
class MaintenanceScheduleController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', MaintenanceSchedule::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = MaintenanceSchedule::query()
            ->when($request->filled('asset_id'), fn ($q) => $q->where('asset_id', $request->integer('asset_id')))
            ->orderBy('next_due_at');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (MaintenanceSchedule $m) => $this->present($m),
        );
    }

    public function store(StoreMaintenanceScheduleRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', MaintenanceSchedule::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $schedule = MaintenanceSchedule::create($request->validated() + ['status' => 'active']);

        return $this->data($this->present($schedule), status: 201);
    }

    public function update(UpdateMaintenanceScheduleRequest $request, int $id): JsonResponse
    {
        $schedule = MaintenanceSchedule::find($id);

        if (! $schedule) {
            return $this->error('not_found', 'Schedule not found.', [], 404);
        }

        if (! $this->allows($request, 'update', MaintenanceSchedule::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $schedule->fill($request->validated())->save();

        return $this->data($this->present($schedule));
    }

    private function present(MaintenanceSchedule $m): array
    {
        return [
            'id' => $m->id,
            'asset_id' => $m->asset_id,
            'cadence' => $m->cadence,
            'next_due_at' => $m->next_due_at?->toIso8601String(),
            'last_done_at' => $m->last_done_at?->toIso8601String(),
            'status' => $m->status,
        ];
    }
}
