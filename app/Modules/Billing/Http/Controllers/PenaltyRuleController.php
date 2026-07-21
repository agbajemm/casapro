<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Models\PenaltyRule;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenaltyRuleController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', PenaltyRule::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data(
            PenaltyRule::query()->orderBy('id')->get()->map(fn (PenaltyRule $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'basis' => $r->basis,
                'rate_bps' => (int) $r->rate_bps,
                'flat_amount' => (int) $r->flat_amount,
                'grace_days' => (int) $r->grace_days,
                'active' => (bool) $r->active,
            ])->all(),
        );
    }
}
