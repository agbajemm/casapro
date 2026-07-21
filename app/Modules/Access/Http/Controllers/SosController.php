<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Events\SosRaised;
use App\Modules\Access\Http\Requests\SosRequest;
use App\Modules\Access\Models\SosAlert;
use App\Modules\Access\Policies\SosPolicy;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;

/** Panic / SOS raise (access.md 2.6). Fires the alert tree via sos.raised. */
class SosController extends ApiController
{
    use HandlesModuleAuth;

    public function raise(SosRequest $request, AuditWriter $audit, AutomationDispatcher $automation): JsonResponse
    {
        if (! $this->policyAllows($request, SosPolicy::class, 'raise')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        $sos = SosAlert::create([
            'estate_id' => $estateId,
            'raised_by' => $request->user()->id,
            'unit_id' => $data['unit_id'] ?? null,
            'kind' => $data['kind'] ?? 'panic',
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => 'raised',
            'raised_at' => now(),
        ]);

        $audit->write(
            action: 'sos.raised',
            estateId: $estateId,
            actorId: $request->user()->id,
            subjectType: 'sos_alert',
            subjectId: $sos->id,
            payload: ['kind' => $sos->kind, 'unit_id' => $sos->unit_id],
        );

        $automation->dispatch(new SosRaised($estateId, [
            'sos_id' => $sos->id,
            'kind' => $sos->kind,
            'unit_id' => $sos->unit_id,
            'location' => ['lat' => $sos->lat, 'lng' => $sos->lng],
        ]));

        return $this->data([
            'sos_id' => $sos->id,
            'status' => $sos->status,
            'raised_at' => $sos->raised_at?->toIso8601String(),
        ], status: 201);
    }
}
