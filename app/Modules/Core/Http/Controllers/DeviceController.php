<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Services\DeviceRegistrar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FCM device registry (core.md 2.3). Registration is routed through B9's
 * DeviceRegistrar so it gains rotation-safe upsert-by-install-id and the
 * occupant-only rule (push.md Section 3); when the Push module is absent Core
 * falls back to its own (user_id, fcm_token) upsert. Sending stays behind
 * PushDriver (Addendum B).
 */
class DeviceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $devices = UserDevice::where('user_id', $request->user()->id)
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn (UserDevice $d) => $this->row($d))
            ->values();

        return $this->data($devices);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:512'],
            'device_install_id' => ['nullable', 'string', 'max:191'],
            'platform' => ['nullable', 'in:ios,android,web'],
            'model' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ]);

        // Route through B9's registrar (rotation-safe upsert + occupant-only).
        if (class_exists(DeviceRegistrar::class)) {
            $device = app(DeviceRegistrar::class)->register($request->user(), $validated);

            // A non-occupant (staff/admin) gets no device row (push.md item 15).
            if (! $device) {
                return $this->data(['registered' => false, 'reason' => 'not_a_push_occupant']);
            }

            return $this->data($this->row($device), status: 201);
        }

        // Fallback: Core's own upsert if the Push module is not installed.
        $device = UserDevice::updateOrCreate(
            ['user_id' => $request->user()->id, 'fcm_token' => $validated['fcm_token']],
            [
                'device_install_id' => $validated['device_install_id'] ?? null,
                'platform' => $validated['platform'] ?? null,
                'model' => $validated['model'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
                'last_seen_at' => now(),
            ],
        );

        return $this->data($this->row($device), status: 201);
    }

    public function destroy(Request $request, UserDevice $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $device->delete();

        return $this->data(['deleted' => true]);
    }

    private function row(UserDevice $device): array
    {
        return [
            'id' => $device->id,
            'device_install_id' => $device->device_install_id,
            'platform' => $device->platform,
            'model' => $device->model,
            'app_version' => $device->app_version,
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
        ];
    }
}
