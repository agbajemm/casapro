<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\StoreVehicleRequest;
use App\Modules\Access\Http\Requests\UpdateVehicleRequest;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Vehicle registry CRUD (access.md 2.4). Object-level ownership. */
class VehicleController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Vehicle::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $user = $request->user();
        $query = Vehicle::query()->orderByDesc('id');

        if (! Access::manages($user)) {
            $unitIds = Access::occupiedUnitIds($user);
            $query->where(function ($q) use ($user, $unitIds) {
                $q->where('created_by', $user->id);
                if ($unitIds) {
                    $q->orWhereIn('unit_id', $unitIds);
                }
            });
        }

        return $this->paginated(
            $query->with('unit')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Vehicle $v) => $this->present($v),
        );
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Vehicle::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $vehicle = Vehicle::create([
            'estate_id' => Access::estateId(),
            'unit_id' => $data['unit_id'] ?? null,
            'occupancy_id' => $data['occupancy_id'] ?? null,
            'created_by' => $request->user()->id,
            'plate' => $data['plate'],
            'plate_normalized' => Access::normalizePlate($data['plate']),
            'make' => $data['make'] ?? null,
            'model' => $data['model'] ?? null,
            'colour' => $data['colour'] ?? null,
        ]);

        return $this->data($this->present($vehicle), status: 201);
    }

    public function show(Request $request, int $vehicle): JsonResponse
    {
        $model = Vehicle::with('unit')->find($vehicle);
        if (! $model) {
            return $this->error('not_found', 'Vehicle not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->present($model));
    }

    public function update(UpdateVehicleRequest $request, int $vehicle): JsonResponse
    {
        $model = Vehicle::find($vehicle);
        if (! $model) {
            return $this->error('not_found', 'Vehicle not found.', [], 404);
        }
        if (! $this->allows($request, 'update', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        foreach (['make', 'model', 'colour', 'unit_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $model->{$field} = $data[$field];
            }
        }
        if (isset($data['plate'])) {
            $model->plate = $data['plate'];
            $model->plate_normalized = Access::normalizePlate($data['plate']);
        }
        $model->save();

        return $this->data($this->present($model));
    }

    public function destroy(Request $request, int $vehicle): JsonResponse
    {
        $model = Vehicle::find($vehicle);
        if (! $model) {
            return $this->error('not_found', 'Vehicle not found.', [], 404);
        }
        if (! $this->allows($request, 'delete', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model->delete();

        return $this->data(['id' => $vehicle, 'deleted' => true]);
    }

    private function present(Vehicle $v): array
    {
        return [
            'id' => $v->id,
            'plate' => $v->plate,
            'make' => $v->make,
            'model' => $v->model,
            'colour' => $v->colour,
            'unit' => $v->unit ? ['id' => $v->unit->id, 'label' => $v->unit->label] : null,
            'created_at' => $v->created_at?->toIso8601String(),
        ];
    }
}
