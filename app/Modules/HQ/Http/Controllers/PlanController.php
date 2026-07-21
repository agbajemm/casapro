<?php

namespace App\Modules\HQ\Http\Controllers;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\EstatePlanChanged;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HQ plans and plan assignment (core.md 2.1).
 */
class PlanController extends ApiController
{
    public function __construct(private AuditWriter $audit) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Plan::class);

        $plans = Plan::orderBy('id')->get()->map(fn (Plan $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'features' => $p->features,
            'ai_daily_token_budget' => $p->ai_daily_token_budget,
        ])->values();

        return $this->data($plans);
    }

    public function show(Request $request, Estate $estate): JsonResponse
    {
        $this->authorize('view', Plan::class);

        return $this->data([
            'estate_id' => $estate->id,
            'plan_id' => $estate->plan_id,
            'plan' => $estate->plan?->only(['id', 'name', 'slug']),
        ]);
    }

    public function assign(Request $request, Estate $estate): JsonResponse
    {
        $this->authorize('assign', Plan::class);

        $validated = $request->validate(['plan_id' => ['required', 'integer', 'exists:plans,id']]);

        $from = $estate->plan_id;
        $estate->plan_id = $validated['plan_id'];
        $estate->save();

        $this->audit->write(
            action: 'estate.plan_changed',
            estateId: $estate->id,
            actorId: $request->user()->id,
            actorKind: 'hq_admin',
            subjectType: 'estate',
            subjectId: $estate->id,
            payload: ['from_plan' => $from, 'to_plan' => $estate->plan_id],
        );

        app(AutomationDispatcher::class)->dispatch(new EstatePlanChanged($estate->id, [
            'estate_id' => $estate->id,
            'from_plan' => $from,
            'to_plan' => $estate->plan_id,
        ]));

        return $this->data([
            'estate_id' => $estate->id,
            'plan_id' => $estate->plan_id,
        ]);
    }
}
