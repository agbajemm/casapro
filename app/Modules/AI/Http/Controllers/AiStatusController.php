<?php

namespace App\Modules\AI\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AI\Http\DegradedResponse;
use App\Modules\AI\Services\AiGate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /ai/status (ai.md 3). Per-estate enabled flag, budget state and degradation
 * tier. Disabled (no key) returns the designed disabled shape, HTTP 200.
 */
class AiStatusController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AiGate $gate, private TenantContext $tenant) {}

    public function show(Request $request): JsonResponse
    {
        $this->authorize('ai:view-status');

        if (! $this->gate->enabled()) {
            return DegradedResponse::disabled();
        }

        $estateId = (int) $this->tenant->id();

        return response()->json([
            'data' => [
                'status' => 'enabled',
                'estate_id' => $estateId,
                'budget' => [
                    'state' => $this->gate->budgetState($estateId),
                    'used_tokens' => $this->gate->usedTokens($estateId),
                    'daily_limit_tokens' => $this->gate->dailyLimit($estateId),
                    'percent' => $this->gate->percentUsed($estateId),
                ],
                'degradation' => [
                    'tier' => $this->gate->degradationTier($estateId),
                    'notice' => $this->gate->notice($estateId),
                    'surfaces' => $this->gate->surfacesMap($estateId),
                ],
            ],
        ]);
    }
}
