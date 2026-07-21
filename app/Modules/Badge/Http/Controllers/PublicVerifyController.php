<?php

namespace App\Modules\Badge\Http\Controllers;

use App\Modules\Badge\Services\BadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public badge verification (badge.md 2.2, 3.3, PUBLIC NO-TENANT, absolute path).
 * Returns only the public subset (status, first name, estate, seal, photo).
 * Uniform-time; an invalid/expired/revoked token returns 404 with status INVALID.
 * No authentication: the HMAC-signed token is the authorization.
 */
class PublicVerifyController
{
    /** Uniform-time floor (microseconds); disabled under testing for a fast suite. */
    private const FLOOR_US = 120000;

    public function page(Request $request, string $token, BadgeService $service): \Symfony\Component\HttpFoundation\Response
    {
        $start = microtime(true);
        $result = $service->verifyPublic($token);
        $data = $this->publicSubset($result, $token);
        $this->uniformTime($start);

        // Contract (badge.md): invalid tokens are 404 at the HTTP layer while
        // still rendering the designed INVALID page for the human at the gate.
        return Inertia::render('Badge/Verify', ['badge' => $data])
            ->toResponse($request)
            ->setStatusCode($data['status'] === 'INVALID' ? 404 : 200);
    }

    public function json(Request $request, string $token, BadgeService $service): JsonResponse
    {
        $start = microtime(true);
        $result = $service->verifyPublic($token);
        $data = $this->publicSubset($result, $token);
        $this->uniformTime($start);

        $status = $result ? 200 : 404;

        return response()->json(['data' => $data], $status);
    }

    public function photo(Request $request, string $token, BadgeService $service): Response
    {
        $result = $service->verifyPublic($token);
        $path = $result['badge']->photo_path ?? null;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return response('', 404);
        }

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function publicSubset(?array $result, string $token): array
    {
        if (! $result) {
            return ['status' => 'INVALID'];
        }

        return [
            'status' => 'ACTIVE',
            'first_name' => $result['first_name'],
            'photo_url' => $result['badge']->photo_path ? url('/v/'.$token.'/photo') : null,
            'estate' => $result['estate'],
            'seal_url' => null,
            'verified_at' => now()->toIso8601String(),
        ];
    }

    private function uniformTime(float $start): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $elapsed = (microtime(true) - $start) * 1_000_000;
        if ($elapsed < self::FLOOR_US) {
            usleep((int) (self::FLOOR_US - $elapsed));
        }
    }
}
