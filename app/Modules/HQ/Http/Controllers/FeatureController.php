<?php

namespace App\Modules\HQ\Http\Controllers;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\EstateFeatureToggled;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\HQ\Policies\HqFeaturePolicy;
use App\Modules\HQ\Services\FeatureResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HQ per-estate feature flags (core.md 2.1, 3.2). Policy: HqFeaturePolicy.
 */
class FeatureController extends ApiController
{
    public function __construct(
        private FeatureResolver $resolver,
        private AuditWriter $audit,
        private HqFeaturePolicy $policy,
    ) {}

    public function show(Request $request, Estate $estate): JsonResponse
    {
        abort_unless($this->policy->view($request->user()), 403);

        return $this->data($this->resolver->resolve($estate));
    }

    public function update(Request $request, Estate $estate): JsonResponse
    {
        abort_unless($this->policy->update($request->user()), 403);

        $validated = $request->validate(['overrides' => ['required', 'array']]);

        $result = $this->resolver->applyOverrides($estate, $validated['overrides']);

        foreach ($validated['overrides'] as $flag => $value) {
            $this->audit->write(
                action: 'estate.feature_toggled',
                estateId: $estate->id,
                actorId: $request->user()->id,
                actorKind: 'hq_admin',
                subjectType: 'estate',
                subjectId: $estate->id,
                payload: ['flag' => $flag, 'value' => $value],
            );

            app(AutomationDispatcher::class)->dispatch(new EstateFeatureToggled($estate->id, [
                'estate_id' => $estate->id,
                'flag' => $flag,
                'value' => $value,
            ]));
        }

        return $this->data($result);
    }
}
