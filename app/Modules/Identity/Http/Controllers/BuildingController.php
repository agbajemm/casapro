<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\Building;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Buildings CRUD (identity.md 2.1). Tenant-scoped via BelongsToEstate.
 */
class BuildingController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Building::class);

        $page = Building::orderBy('name')->cursorPaginate($request->integer('per_page', 25));

        return $this->paginated($page, fn (Building $b) => $this->row($b));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Building::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'label' => ['nullable', 'string', 'max:40'],
        ]);

        $building = Building::create($validated);

        return $this->data($this->row($building), status: 201);
    }

    public function show(Request $request, Building $building): JsonResponse
    {
        $this->authorize('view', $building);

        return $this->data($this->row($building));
    }

    public function update(Request $request, Building $building): JsonResponse
    {
        $this->authorize('update', $building);

        $building->fill($request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'label' => ['sometimes', 'nullable', 'string', 'max:40'],
        ]))->save();

        return $this->data($this->row($building));
    }

    public function destroy(Request $request, Building $building): JsonResponse
    {
        $this->authorize('delete', $building);

        abort_if($building->units()->exists(), 409, 'Building has units; remove them first.');
        $building->delete();

        return $this->data(['deleted' => true]);
    }

    private function row(Building $b): array
    {
        return [
            'id' => $b->id,
            'name' => $b->name,
            'label' => $b->label,
            'unit_count' => $b->units()->count(),
        ];
    }
}
