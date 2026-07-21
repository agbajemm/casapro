<?php

namespace App\Modules\Deposits\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deposits\Http\Requests\AddPhotosRequest;
use App\Modules\Deposits\Http\Requests\StoreInspectionRequest;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Deposits\Models\InspectionPhoto;
use App\Modules\Deposits\Services\InspectionService;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Move-in/move-out inspections + degradable AI comparator (deposits.md M11). */
class InspectionController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Inspection::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Inspection::query()->orderByDesc('id')
            ->when($request->query('occupancy'), fn ($q, $v) => $q->where('occupancy_id', $v))
            ->when($request->query('booking'), fn ($q, $v) => $q->where('booking_id', $v))
            ->when($request->query('kind'), fn ($q, $v) => $q->where('kind', $v));

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Inspection $i) => $this->summary($i),
        );
    }

    public function store(StoreInspectionRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Inspection::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $inspection = Inspection::create([
            'booking_id' => $data['booking_id'] ?? null,
            'occupancy_id' => $data['occupancy_id'] ?? null,
            'unit_id' => $data['unit_id'] ?? null,
            'kind' => $data['kind'],
            'status' => 'open',
            'created_by' => $request->user()->id,
        ]);

        return $this->data($this->detail($inspection), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->error('not_found', 'Inspection not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $inspection)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($inspection, withPhotos: true));
    }

    public function addPhotos(AddPhotosRequest $request, int $id, InspectionService $service): JsonResponse
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->error('not_found', 'Inspection not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Deposits\Policies\InspectionPolicy::class, 'addPhotos', $inspection)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }
        if ($inspection->isCompleted()) {
            return $this->error('conflict', 'Inspection is locked.', [], 409);
        }

        $photos = $service->addPhotos($inspection, $request->validated(), $request->user());

        return $this->data(['added' => count($photos), 'room' => $request->validated()['room']], status: 201);
    }

    public function complete(Request $request, int $id, InspectionService $service): JsonResponse
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->error('not_found', 'Inspection not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Deposits\Policies\InspectionPolicy::class, 'complete', $inspection)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $service->complete($inspection);

        return $this->data($this->detail($inspection->fresh()));
    }

    public function report(Request $request, int $id, InspectionService $service): JsonResponse
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->error('not_found', 'Inspection not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Deposits\Policies\InspectionPolicy::class, 'requestReport', $inspection)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $result = $service->requestReport($inspection);

        // AI-degraded is HTTP 200 with data.status, never an error (CONVENTIONS.md).
        $status = ($result['status'] ?? null) === 'queued' ? 202 : 200;

        return $this->data($result, status: $status);
    }

    private function summary(Inspection $i): array
    {
        return [
            'id' => $i->id,
            'kind' => $i->kind,
            'status' => $i->status,
            'booking_id' => $i->booking_id,
            'occupancy_id' => $i->occupancy_id,
            'unit_id' => $i->unit_id,
            'completed_at' => $i->completed_at?->toIso8601String(),
        ];
    }

    private function detail(Inspection $i, bool $withPhotos = false): array
    {
        $out = $this->summary($i);

        if ($withPhotos) {
            $out['photos'] = $i->photos()->orderBy('room')->get()->map(fn (InspectionPhoto $p) => [
                'id' => $p->id,
                'room' => $p->room,
                'captured_at' => $p->captured_at?->toIso8601String(),
            ])->all();

            $report = \App\Modules\Deposits\Models\InspectionReport::where('inspection_id', $i->id)->latest('id')->first();
            $out['report'] = $report ? [
                'id' => $report->id,
                'status' => $report->status,
                'label' => $report->label,
                'summary' => $report->summary,
                'findings' => $report->findings ?? [],
                'generated_by' => $report->generated_by,
            ] : null;
        }

        return $out;
    }
}
