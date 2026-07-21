<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TOTP 2FA management (core.md 2.4). disable and recovery-code regeneration are
 * step-up gated by RequireStepUp middleware on the route.
 */
class TwoFactorController extends ApiController
{
    public function __construct(private TwoFactorService $service) {}

    public function enroll(Request $request): JsonResponse
    {
        return $this->data($this->service->enroll($request->user()));
    }

    public function confirm(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);

        return $this->data($this->service->confirm($request->user(), $request->string('code')));
    }

    public function disable(Request $request): JsonResponse
    {
        $this->service->disable($request->user());

        return $this->data(['totp_enabled' => false]);
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        return $this->data(['recovery_codes' => $this->service->regenerateRecoveryCodes($request->user())]);
    }
}
