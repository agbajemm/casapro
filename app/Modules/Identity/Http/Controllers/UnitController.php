<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Units CRUD (identity.md 2.1). Tenant-scoped.
 */
class UnitController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Unit::class);

        $query = Unit::query()
            ->when($request->integer('building_id'), fn ($q, $id) => $q->where('building_id', $id))
            ->when($request->query('floor'), fn ($q, $f) => $q->where('floor', $f))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->orderBy('label');

        $page = $query->cursorPaginate($request->integer('per_page', 25));

        return $this->paginated($page, fn (Unit $u) => $this->row($u));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Unit::class);

        $validated = $request->validate([
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'block' => ['nullable', 'string', 'max:40'],
            'floor' => ['nullable', 'string', 'max:40'],
            'label' => ['required', 'string', 'max:60'],
            'type' => ['nullable', 'string', 'max:40'],
            'sqm' => ['nullable', 'numeric', 'min:0'],
        ]);

        $unit = Unit::create($validated);

        return $this->data($this->row($unit), status: 201);
    }

    public function show(Request $request, Unit $unit): JsonResponse
    {
        $this->authorize('view', $unit);

        return $this->data($this->row($unit, withOccupancy: true));
    }

    public function update(Request $request, Unit $unit): JsonResponse
    {
        $this->authorize('update', $unit);

        $unit->fill($request->validate([
            'building_id' => ['sometimes', 'nullable', 'integer', 'exists:buildings,id'],
            'floor' => ['sometimes', 'nullable', 'string', 'max:40'],
            'label' => ['sometimes', 'string', 'max:60'],
            'type' => ['sometimes', 'nullable', 'string', 'max:40'],
            'sqm' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ]))->save();

        return $this->data($this->row($unit));
    }

    public function destroy(Request $request, Unit $unit): JsonResponse
    {
        $this->authorize('delete', $unit);

        $unit->delete();

        return $this->data(['deleted' => true]);
    }

    private function row(Unit $u, bool $withOccupancy = false): array
    {
        $active = $u->occupancies()->where('status', 'active')->whereNull('parent_occupancy_id')->first();

        return [
            'id' => $u->id,
            'building_id' => $u->building_id,
            'block' => $u->block,
            'floor' => $u->floor,
            'label' => $u->label,
            'type' => $u->type,
            'sqm' => $u->sqm,
            'status' => $active ? 'occupied' : 'vacant',
            'active_occupancy' => $active ? ['id' => $active->id, 'role' => $active->role, 'user_id' => $active->user_id] : null,
        ];
    }
}
