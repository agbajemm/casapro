<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Http\Requests\StoreBillingPlanRequest;
use App\Modules\Billing\Http\Requests\UpdateBillingPlanRequest;
use App\Modules\Billing\Models\BillingPlan;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingPlanController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', BillingPlan::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            BillingPlan::query()->orderByDesc('id')->cursorPaginate($this->perPage($request)),
            fn (BillingPlan $p) => $this->present($p),
        );
    }

    public function store(StoreBillingPlanRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', BillingPlan::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $plan = BillingPlan::create($request->validated());

        return $this->data($this->present($plan), status: 201);
    }

    public function update(UpdateBillingPlanRequest $request, int $id): JsonResponse
    {
        $plan = BillingPlan::find($id);

        if (! $plan) {
            return $this->error('not_found', 'Plan not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $plan)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $plan->update($request->validated());

        return $this->data($this->present($plan));
    }

    private function perPage(Request $request): int
    {
        return min(100, max(1, (int) $request->integer('per_page', 25)));
    }

    private function present(BillingPlan $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'basis' => $p->basis,
            'unit_price' => (int) $p->unit_price,
            'unit_type' => $p->unit_type,
            'active' => (bool) $p->active,
        ];
    }
}
