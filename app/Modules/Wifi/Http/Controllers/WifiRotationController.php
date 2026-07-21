<?php

namespace App\Modules\Wifi\Http\Controllers;

use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Wifi\Http\Requests\RotateRequest;
use App\Modules\Wifi\Http\Requests\RotationUpdateRequest;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Policies\WifiRotationPolicy;
use App\Modules\Wifi\Services\WifiCredentialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rotation schedule + rotate (wifi.md 2.2, 3.5). Facility/admin. */
class WifiRotationController extends ApiController
{
    use HandlesModuleAuth;

    public function show(Request $request, int $network): JsonResponse
    {
        $net = WifiNetwork::find($network);
        if (! $net) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! app(WifiRotationPolicy::class)->view($request->user(), $net)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->presentRotation($net));
    }

    public function update(RotationUpdateRequest $request, int $network): JsonResponse
    {
        $net = WifiNetwork::find($network);
        if (! $net) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! app(WifiRotationPolicy::class)->update($request->user(), $net)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $net->rotation_interval_days = $data['interval_days'];
        $net->rotation_reminder_lead_days = $data['reminder_lead_days'] ?? null;
        $net->rotation_due_at = now()->addDays($data['interval_days']);
        $net->save();

        return $this->data($this->presentRotation($net));
    }

    public function rotate(RotateRequest $request, int $network, WifiCredentialService $service): JsonResponse
    {
        $net = WifiNetwork::find($network);
        if (! $net) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! app(WifiRotationPolicy::class)->rotate($request->user(), $net)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $result = $service->rotate($request->user(), $net, $request->validated()['password'] ?? null);
        $net->refresh();

        return $this->data([
            'network_id' => $net->id,
            'new_credential' => ['id' => $result['new']->id, 'version' => $result['new']->version, 'status' => 'active'],
            'previous_credential' => $result['previous'] ? [
                'id' => $result['previous']->id, 'version' => $result['previous']->version, 'status' => 'retired',
            ] : null,
            'rotation_due_at' => $net->rotation_due_at?->toIso8601String(),
        ], status: 201);
    }

    private function presentRotation(WifiNetwork $net): array
    {
        return [
            'network_id' => $net->id,
            'interval_days' => $net->rotation_interval_days,
            'reminder_lead_days' => $net->rotation_reminder_lead_days,
            'due_at' => $net->rotation_due_at?->toIso8601String(),
        ];
    }
}
