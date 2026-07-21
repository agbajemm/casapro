<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Ops\Http\Requests\StoreAssetRequest;
use App\Modules\Ops\Http\Requests\StoreAssetServiceRequest;
use App\Modules\Ops\Http\Requests\UpdateAssetRequest;
use App\Modules\Ops\Models\Asset;
use App\Modules\Ops\Models\AssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Asset registry with service history (ops.md). Operations roles only; DELETE is a
 * soft delete. Money (service cost) is integer kobo.
 */
class AssetController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Asset::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Asset::query()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Asset $a) => $this->summary($a),
        );
    }

    public function store(StoreAssetRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Asset::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $asset = Asset::create($request->validated());

        return $this->data($this->detail($asset), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $asset = Asset::find($id);

        if (! $asset) {
            return $this->error('not_found', 'Asset not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $asset)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($asset, withHistory: true));
    }

    public function update(UpdateAssetRequest $request, int $id): JsonResponse
    {
        $asset = Asset::find($id);

        if (! $asset) {
            return $this->error('not_found', 'Asset not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $asset)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $asset->fill($request->validated())->save();

        return $this->data($this->detail($asset));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $asset = Asset::find($id);

        if (! $asset) {
            return $this->error('not_found', 'Asset not found.', [], 404);
        }

        if (! $this->allows($request, 'delete', $asset)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $asset->delete();

        return $this->data(['id' => $id, 'deleted' => true]);
    }

    public function services(Request $request, int $id): JsonResponse
    {
        $asset = Asset::find($id);

        if (! $asset) {
            return $this->error('not_found', 'Asset not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $asset)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            $asset->services()->orderByDesc('serviced_at')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (AssetService $s) => $this->presentService($s),
        );
    }

    public function storeService(StoreAssetServiceRequest $request, int $id): JsonResponse
    {
        $asset = Asset::find($id);

        if (! $asset) {
            return $this->error('not_found', 'Asset not found.', [], 404);
        }

        if (! $this->allows($request, 'service', $asset)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $service = AssetService::create([
            'estate_id' => $asset->estate_id,
            'asset_id' => $asset->id,
            'serviced_at' => $data['serviced_at'] ?? now(),
            'performed_by' => $data['performed_by'] ?? null,
            'cost' => $data['cost'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        return $this->data($this->presentService($service), status: 201);
    }

    private function summary(Asset $a): array
    {
        return [
            'id' => $a->id,
            'name' => $a->name,
            'category' => $a->category,
            'serial' => $a->serial,
            'location' => $a->location,
            'status' => $a->status,
            'warranty_expires_at' => $a->warranty_expires_at?->toDateString(),
        ];
    }

    private function detail(Asset $a, bool $withHistory = false): array
    {
        $detail = $this->summary($a) + [
            'service_count' => (int) $a->services()->count(),
        ];

        if ($withHistory) {
            $detail['services'] = $a->services()->orderByDesc('serviced_at')->get()
                ->map(fn (AssetService $s) => $this->presentService($s))->all();
        }

        return $detail;
    }

    private function presentService(AssetService $s): array
    {
        return [
            'id' => $s->id,
            'asset_id' => $s->asset_id,
            'serviced_at' => $s->serviced_at?->toIso8601String(),
            'performed_by' => $s->performed_by,
            'cost' => (int) $s->cost,
            'notes' => $s->notes,
        ];
    }
}
