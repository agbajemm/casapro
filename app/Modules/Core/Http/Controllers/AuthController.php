<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Http\Requests\LoginRequest;
use App\Modules\Core\Http\Requests\OtpRequestRequest;
use App\Modules\Core\Http\Requests\OtpVerifyRequest;
use App\Modules\Core\Http\Requests\RegisterInviteRequest;
use App\Modules\Core\Http\Requests\StepUpRequest;
use App\Modules\Core\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Canonical auth endpoints (core.md 2.2). All NO-TENANT. Uniform message on
 * failure so account presence is never disclosed (SECURITY.md 4.3).
 */
class AuthController extends ApiController
{
    public function __construct(private AuthService $auth) {}

    public function registerInvite(RegisterInviteRequest $request): JsonResponse
    {
        $result = $this->auth->registerFromInvite(
            $request->string('token'),
            $request->string('name'),
            $request->string('password'),
            $request->input('phone'),
        );

        return $this->data([
            'token' => $result['token'],
            'user' => $this->userPayload($result['user']),
        ], status: 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login(
            $request->string('email'),
            $request->string('password'),
            $request->string('device_name'),
            $request->ip(),
        );

        if (! $result) {
            return $this->error('unauthenticated', 'These credentials do not match our records.', status: 401);
        }

        return $this->data([
            'token' => $result['token'],
            'user' => $this->userPayload($result['user']),
        ]);
    }

    public function otpRequest(OtpRequestRequest $request): JsonResponse
    {
        // Uniform-time, uniform-message: always the same response regardless of
        // whether the email exists (SECURITY.md Section 5 / 2 throttle.otp).
        $this->auth->issueOtp($request->string('email'));

        return $this->data(['status' => 'sent', 'message' => 'If the address is valid, a code has been sent.']);
    }

    public function otpVerify(OtpVerifyRequest $request): JsonResponse
    {
        $result = $this->auth->verifyOtp(
            $request->string('email'),
            $request->string('code'),
            $request->string('device_name'),
        );

        if (! $result) {
            return $this->error('unauthenticated', 'That code is invalid or has expired.', status: 401);
        }

        return $this->data([
            'token' => $result['token'],
            'user' => $this->userPayload($result['user']),
        ]);
    }

    public function stepUp(StepUpRequest $request): JsonResponse
    {
        $ok = $this->auth->stepUp(
            $request->user(),
            $request->string('method'),
            $request->string('code'),
        );

        if (! $ok) {
            return $this->error('forbidden', 'Step-up verification failed.', ['step_up' => 'failed'], 403);
        }

        return $this->data([
            'stepped_up_until' => $request->user()->currentAccessToken()->stepped_up_until->toIso8601String(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->data(['status' => 'logged_out']);
    }

    private function userPayload($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'locale' => $user->locale,
            'totp_required' => $this->auth->totpRequired($user),
        ];
    }
}
