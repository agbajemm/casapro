<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Http\Requests\StoreBillingCycleRequest;
use App\Modules\Billing\Jobs\GenerateInvoicesJob;
use App\Modules\Billing\Models\BillingCycle;
use App\Modules\Billing\Models\BillingPlan;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingCycleController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', BillingCycle::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            BillingCycle::query()->orderByDesc('id')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (BillingCycle $c) => $this->present($c),
        );
    }

    public function store(StoreBillingCycleRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', BillingCycle::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        if (! BillingPlan::whereKey($data['billing_plan_id'])->exists()) {
            return $this->error('validation_failed', 'Unknown plan.', ['billing_plan_id' => 'not_found'], 422);
        }

        $cycle = BillingCycle::create($data + ['status' => 'draft']);

        return $this->data($this->present($cycle), status: 201);
    }

    public function generate(Request $request, int $id): JsonResponse
    {
        $cycle = BillingCycle::find($id);

        if (! $cycle) {
            return $this->error('not_found', 'Cycle not found.', [], 404);
        }

        if (! $this->allows($request, 'generate', Invoice::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $cycle->forceFill(['status' => 'generating'])->save();

        // Slow fan-out is queued per B2 laws; the endpoint returns a run id.
        GenerateInvoicesJob::dispatch($cycle->id);

        return $this->data([
            'run_id' => 'cyc_'.$cycle->id,
            'cycle_id' => $cycle->id,
            'status' => 'generating',
        ], status: 202);
    }

    private function present(BillingCycle $c): array
    {
        return [
            'id' => $c->id,
            'billing_plan_id' => $c->billing_plan_id,
            'label' => $c->label,
            'frequency' => $c->frequency,
            'period_start' => $c->period_start?->toDateString(),
            'period_end' => $c->period_end?->toDateString(),
            'due_on' => $c->due_on?->toDateString(),
            'status' => $c->status,
        ];
    }
}
