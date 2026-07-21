<?php

namespace App\Modules\HQ\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\HQ\Policies\ImpersonationPolicy;
use App\Modules\HQ\Services\ImpersonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HQ impersonation start/stop (core.md 3.4). Start is step-up gated (RequireStepUp)
 * and audited on both edges. Policy: ImpersonationPolicy.
 */
class ImpersonationController extends ApiController
{
    public function __construct(private ImpersonationService $service, private ImpersonationPolicy $policy) {}

    public function start(Request $request): JsonResponse
    {
        abort_unless($this->policy->start($request->user()), 403);

        $validated = $request->validate([
            'estate_id' => ['required', 'integer', 'exists:estates,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->service->start(
            $request->user(),
            $validated['estate_id'],
            $validated['user_id'],
            $validated['reason'],
        );

        return $this->data([
            'impersonation_id' => $result['impersonation_id'],
            'token' => $result['token'],
            'estate_id' => $result['estate']->id,
            'acting_as' => ['id' => $result['target']->id, 'name' => $result['target']->name],
            'banner' => "You are viewing {$result['estate']->name} as {$result['target']->name}.",
            'expires_at' => $result['expires_at']->toIso8601String(),
        ], status: 201);
    }

    public function stop(Request $request): JsonResponse
    {
        abort_unless($this->policy->stop($request->user()), 403);

        $validated = $request->validate([
            'estate_id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
        ]);

        $this->service->stop($request->user(), $validated['estate_id'], $validated['user_id']);

        return $this->data(['status' => 'stopped']);
    }
}
