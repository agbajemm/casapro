<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\GateVerifyRequest;
use App\Modules\Access\Http\Requests\PlateLookupRequest;
use App\Modules\Access\Http\Requests\WalkInRequest;
use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Policies\GatePolicy;
use App\Modules\Access\Services\GateVerificationService;
use App\Modules\Access\Services\PlateRegistryService;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Access\Events\GateWalkInLogged;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gate Station operations (access.md 2.2). Security role only. Verify is
 * uniform-time and throttled by throttle.badge-verify; vision assists (plate)
 * never open a barrier on their own (checklist 15).
 */
class GateController extends ApiController
{
    use HandlesModuleAuth;

    public function verify(GateVerifyRequest $request, GateVerificationService $service, UploadService $uploads): JsonResponse
    {
        if (! $this->policyAllows($request, GatePolicy::class, 'verify')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        $photoPath = null;
        if (! empty($data['photo_upload_token'])) {
            $row = $uploads->consume($request->user(), $data['photo_upload_token'], 'gate');
            $photoPath = 'estates/'.$estateId.'/gate/'.$row->id.'.jpg';
        }

        $payload = $service->verify($request->user(), $estateId, $data['input'], $data['gate'] ?? null, $photoPath);

        return $this->data($payload);
    }

    public function plateLookup(PlateLookupRequest $request, PlateRegistryService $registry): JsonResponse
    {
        if (! $this->policyAllows($request, GatePolicy::class, 'lookup')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $result = $registry->lookup(Access::estateId(), $request->validated()['plate']);

        return $this->data($result);
    }

    public function walkIn(WalkInRequest $request, AuditWriter $audit, AutomationDispatcher $automation, UploadService $uploads): JsonResponse
    {
        if (! $this->policyAllows($request, GatePolicy::class, 'logWalkIn')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        $photoPath = null;
        if (! empty($data['photo_upload_token'])) {
            $row = $uploads->consume($request->user(), $data['photo_upload_token'], 'gate');
            $photoPath = 'estates/'.$estateId.'/gate/'.$row->id.'.jpg';
        }

        $log = GateLog::create([
            'estate_id' => $estateId,
            'unit_id' => $data['unit_id'] ?? null,
            'verified_by' => $request->user()->id,
            'direction' => 'in',
            'type' => 'walk_in',
            'visitor_name' => $data['name'],
            'reason' => $data['reason'] ?? null,
            'photo_path' => $photoPath,
            'entered_at' => now(),
        ]);

        $audit->write(
            action: 'gate.walk_in_logged',
            estateId: $estateId,
            actorId: $request->user()->id,
            subjectType: 'gate_log',
            subjectId: $log->id,
            payload: ['unit_id' => $log->unit_id, 'reason' => $log->reason],
        );

        $automation->dispatch(new GateWalkInLogged($estateId, ['log_id' => $log->id, 'unit_id' => $log->unit_id]));

        return $this->data($this->presentLog($log, $request), status: 201);
    }

    public function logExit(Request $request, int $log): JsonResponse
    {
        if (! $this->policyAllows($request, GatePolicy::class, 'logExit')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $entry = GateLog::find($log);
        if (! $entry) {
            return $this->error('not_found', 'Gate log not found.', [], 404);
        }
        if ($entry->exited_at) {
            return $this->error('conflict', 'Exit already stamped.', [], 409);
        }

        $entry->exited_at = now();
        $entry->save();

        return $this->data($this->presentLog($entry, $request));
    }

    private function presentLog(GateLog $log, Request $request): array
    {
        return [
            'log_id' => $log->id,
            'direction' => $log->direction,
            'type' => $log->type,
            'verdict' => $log->verdict,
            'unit' => $log->unit ? ['id' => $log->unit->id, 'label' => $log->unit->label] : null,
            'verified_by' => ['id' => $request->user()->id, 'name' => $request->user()->name],
            'visitor_name' => $log->visitor_name,
            'entered_at' => $log->entered_at?->toIso8601String(),
            'exited_at' => $log->exited_at?->toIso8601String(),
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }
}
