<?php

namespace App\Modules\Core\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sanctum session/token management (core.md 2.5, SEC-P2-07). The stolen-device
 * control: list active tokens per device, revoke one or all-others remotely.
 */
class SessionController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()->id;

        $sessions = $request->user()->tokens()
            ->whereNull('impersonated_by')
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'device_name' => $t->name,
                'ip' => $t->last_ip,
                'current' => $t->id === $currentId,
                'last_used_at' => $t->last_used_at?->toIso8601String(),
                'created_at' => $t->created_at?->toIso8601String(),
            ])
            ->values();

        return $this->data($sessions);
    }

    public function revoke(Request $request, string $session): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()->id;

        if ($request->query('scope') === 'others') {
            $count = $request->user()->tokens()->where('id', '!=', $currentId)->delete();

            return $this->data(['revoked' => $count]);
        }

        $count = $request->user()->tokens()->where('id', (int) $session)->delete();

        abort_if($count === 0, 404, 'Session not found.');

        return $this->data(['revoked' => $count]);
    }
}
