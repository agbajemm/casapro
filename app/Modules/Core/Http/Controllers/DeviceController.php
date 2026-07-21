<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FCM device registry (core.md 2.3). Sending stays behind PushDriver (Addendum B).
 */
class DeviceController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'in:ios,android,web'],
            'model' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ]);

        $device = UserDevice::updateOrCreate(
            ['user_id' => $request->user()->id, 'fcm_token' => $validated['fcm_token']],
            [
                'platform' => $validated['platform'] ?? null,
                'model' => $validated['model'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
                'last_seen_at' => now(),
            ],
        );

        return $this->data(['id' => $device->id, 'platform' => $device->platform], status: 201);
    }

    public function destroy(Request $request, UserDevice $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 403);

        $device->delete();

        return $this->data(['deleted' => true]);
    }
}
