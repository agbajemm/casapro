<?php

namespace App\Modules\Wifi\Http\Controllers;

use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Wifi\Http\Requests\StoreCredentialRequest;
use App\Modules\Wifi\Http\Requests\UpdateCredentialRequest;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Policies\WifiCredentialPolicy;
use App\Modules\Wifi\Services\WifiCredentialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * WiFi credentials (wifi.md 2.2). Metadata only in list/show, plaintext never
 * echoed. Reveal is audited, rate-limited by throttle.credential-reveal, and
 * step-up gated for any scope beyond the caller's own unit (checklist 9).
 */
class WifiCredentialController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request, int $network): JsonResponse
    {
        $net = WifiNetwork::find($network);
        if (! $net) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! app(WifiCredentialPolicy::class)->viewAny($request->user(), $net)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            WifiCredential::query()->where('network_id', $net->id)->orderByDesc('version')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (WifiCredential $c) => $this->present($c),
        );
    }

    public function store(StoreCredentialRequest $request, int $network, WifiCredentialService $service): JsonResponse
    {
        $net = WifiNetwork::find($network);
        if (! $net) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! app(WifiCredentialPolicy::class)->create($request->user(), $net)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $credential = $service->create(
            $request->user(),
            $net,
            $data['password'],
            $data['effective_from'] ?? null,
            $data['effective_to'] ?? null,
            $data['occupancy_id'] ?? null,
            $data['expires_at'] ?? null,
        );

        return $this->data($this->present($credential), status: 201);
    }

    public function update(UpdateCredentialRequest $request, int $credential, WifiCredentialService $service): JsonResponse
    {
        $model = WifiCredential::find($credential);
        if (! $model) {
            return $this->error('not_found', 'Credential not found.', [], 404);
        }
        if (! app(WifiCredentialPolicy::class)->update($request->user(), $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        // A new password creates a new version via rotation (wifi.md 2.2).
        if (! empty($data['password'])) {
            $result = $service->rotate($request->user(), $model->network, $data['password']);

            return $this->data($this->present($result['new']));
        }

        foreach (['effective_from', 'effective_to'] as $field) {
            if (array_key_exists($field, $data)) {
                $model->{$field} = $data[$field];
            }
        }
        $model->save();

        return $this->data($this->present($model));
    }

    /**
     * Audited reveal. Own-unit reveals need no step-up; any broader scope requires
     * an armed step-up window (checklist 9). An expired stayer card returns 409.
     */
    public function reveal(Request $request, int $credential, WifiCredentialService $service): JsonResponse
    {
        $model = WifiCredential::with('network')->find($credential);
        if (! $model) {
            return $this->error('not_found', 'Credential not found.', [], 404);
        }

        $policy = app(WifiCredentialPolicy::class);

        if (! $policy->reveal($request->user(), $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if ($model->isExpired()) {
            return $this->error('conflict', 'This credential has expired.', [], 409);
        }

        $ownUnit = $policy->isOwnUnit($request->user(), $model);
        if (! $ownUnit && ! $this->steppedUp($request)) {
            return $this->error('forbidden', 'Step-up authentication required.', ['step_up' => 'required'], 403);
        }

        $result = $service->reveal($request->user(), $model, steppedUp: ! $ownUnit && $this->steppedUp($request));

        return $this->data($result);
    }

    private function present(WifiCredential $c): array
    {
        return [
            'id' => $c->id,
            'network_id' => $c->network_id,
            'version' => $c->version,
            'has_password' => true,
            'status' => $c->isExpired() ? 'expired' : $c->status,
            'effective_from' => $c->effective_from?->toIso8601String(),
            'effective_to' => $c->effective_to?->toIso8601String(),
            'rotation_due_at' => $c->rotation_due_at?->toIso8601String(),
            'expires_at' => $c->expires_at?->toIso8601String(),
        ];
    }
}
