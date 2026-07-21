<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deliveries\Http\Requests\StoreSavedVendorRequest;
use App\Modules\Deliveries\Http\Requests\UpdateSavedVendorRequest;
use App\Modules\Deliveries\Models\SavedVendor;
use App\Modules\Deliveries\Policies\SavedVendorPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recurring saved vendors (deliveries.md 2.1). NO-TENANT /me group, owner-only: every
 * action is scoped to the caller's own rows; a soft delete keeps history.
 */
class SavedVendorController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, SavedVendorPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $vendors = SavedVendor::where('user_id', $request->user()->id)
            ->orderBy('label')
            ->get()
            ->map(fn (SavedVendor $v) => $this->present($v));

        return $this->data($vendors);
    }

    public function store(StoreSavedVendorRequest $request): JsonResponse
    {
        if (! $this->policyAllows($request, SavedVendorPolicy::class, 'create')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $vendor = SavedVendor::create([
            'user_id' => $request->user()->id,
            'label' => $data['label'],
            'default_preference' => $data['default_preference'] ?? 'call_me',
        ]);

        return $this->data($this->present($vendor), status: 201);
    }

    public function update(UpdateSavedVendorRequest $request, int $vendor): JsonResponse
    {
        $model = SavedVendor::find($vendor);
        if (! $model) {
            return $this->error('not_found', 'Saved vendor not found.', [], 404);
        }
        if (! $this->policyAllows($request, SavedVendorPolicy::class, 'update', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model->fill($request->validated())->save();

        return $this->data($this->present($model));
    }

    public function destroy(Request $request, int $vendor): JsonResponse
    {
        $model = SavedVendor::find($vendor);
        if (! $model) {
            return $this->error('not_found', 'Saved vendor not found.', [], 404);
        }
        if (! $this->policyAllows($request, SavedVendorPolicy::class, 'delete', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model->delete();

        return $this->data(['deleted' => true]);
    }

    private function present(SavedVendor $v): array
    {
        return [
            'id' => $v->id,
            'label' => $v->label,
            'default_preference' => $v->default_preference,
            'created_at' => $v->created_at?->toIso8601String(),
        ];
    }
}
