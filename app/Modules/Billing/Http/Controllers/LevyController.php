<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Events\LevyCreated;
use App\Modules\Billing\Events\PledgeRecorded;
use App\Modules\Billing\Http\Requests\StoreLevyRequest;
use App\Modules\Billing\Http\Requests\StorePledgeRequest;
use App\Modules\Billing\Models\Levy;
use App\Modules\Billing\Models\LevyPledge;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LevyController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Levy::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            Levy::query()->orderByDesc('id')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Levy $l) => $this->summary($l),
        );
    }

    public function store(StoreLevyRequest $request, AutomationDispatcher $dispatcher): JsonResponse
    {
        if (! $this->allows($request, 'create', Levy::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $levy = Levy::create($request->validated() + ['status' => 'open']);

        $dispatcher->dispatch(new LevyCreated($levy->estate_id, ['levy_id' => $levy->id, 'target_amount' => $levy->target_amount]));

        return $this->data($this->detail($levy), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $levy = Levy::find($id);

        if (! $levy) {
            return $this->error('not_found', 'Levy not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $levy)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($levy));
    }

    public function pledges(Request $request, int $id): JsonResponse
    {
        $levy = Levy::find($id);

        if (! $levy) {
            return $this->error('not_found', 'Levy not found.', [], 404);
        }

        if (! $this->allows($request, 'viewAny', LevyPledge::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            $levy->pledges()->orderByDesc('id')->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (LevyPledge $p) => $this->presentPledge($p),
        );
    }

    public function pledge(Request $request, int $id, StorePledgeRequest $storeRequest, AutomationDispatcher $dispatcher): JsonResponse
    {
        $levy = Levy::find($id);

        if (! $levy) {
            return $this->error('not_found', 'Levy not found.', [], 404);
        }

        if (! $this->allows($request, 'create', LevyPledge::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $storeRequest->validated();

        $pledge = LevyPledge::create([
            'levy_id' => $levy->id,
            'unit_id' => $data['unit_id'] ?? null,
            'user_id' => $request->user()->id,
            'amount' => $data['amount'],
            'status' => 'pledged',
            'pledged_at' => now(),
        ]);

        $dispatcher->dispatch(new PledgeRecorded($levy->estate_id, ['levy_id' => $levy->id, 'amount' => $pledge->amount, 'user_id' => $request->user()->id]));

        return $this->data($this->presentPledge($pledge), status: 201);
    }

    private function summary(Levy $l): array
    {
        return [
            'id' => $l->id,
            'name' => $l->name,
            'target_amount' => (int) $l->target_amount,
            'due_on' => $l->due_on?->toDateString(),
            'status' => $l->status,
        ];
    }

    private function detail(Levy $l): array
    {
        return $this->summary($l) + [
            'description' => $l->description,
            'pledged_total' => (int) $l->pledges()->sum('amount'),
            'pledge_count' => (int) $l->pledges()->count(),
        ];
    }

    private function presentPledge(LevyPledge $p): array
    {
        return [
            'id' => $p->id,
            'levy_id' => $p->levy_id,
            'unit_id' => $p->unit_id,
            'amount' => (int) $p->amount,
            'status' => $p->status,
            'pledged_at' => $p->pledged_at?->toIso8601String(),
        ];
    }
}
