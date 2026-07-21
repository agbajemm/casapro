<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\ScreeningRequest;
use App\Modules\Access\Policies\ScreeningPolicy;
use App\Modules\Access\Services\ScreeningService;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;

/**
 * Screening (access.md 2.5, 3.6, SEC-P2-12). Every run is audited and runs under
 * throttle.credential-reveal (tighter than default) so a guard account cannot
 * enumerate the network watchlist. Returns the minimal flag subset plus note only.
 */
class ScreeningController extends ApiController
{
    use HandlesModuleAuth;

    public function run(ScreeningRequest $request, ScreeningService $screening, AuditWriter $audit): JsonResponse
    {
        if (! $this->policyAllows($request, ScreeningPolicy::class, 'run')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        $flag = $screening->screen(
            $estateId,
            name: $data['name'] ?? null,
            plate: $data['plate'] ?? null,
            phone: $data['phone'] ?? null,
        );

        // Every screening read is audited with the actor and query subject.
        $audit->write(
            action: 'screening.run',
            estateId: $estateId,
            actorId: $request->user()->id,
            subjectType: 'screening',
            subjectId: null,
            payload: [
                'query' => array_filter([
                    'name' => $data['name'] ?? null,
                    'plate' => isset($data['plate']) ? Access::normalizePlate($data['plate']) : null,
                    'phone' => $data['phone'] ?? null,
                ]),
                'matched' => $flag !== null,
            ],
        );

        return $this->data([
            'matched' => $flag !== null,
            'flag' => $flag ? [
                'level' => $flag['level'],
                'scope' => $flag['scope'],
                'categories' => $flag['categories'],
                'note' => $flag['note'],
            ] : null,
        ]);
    }
}
