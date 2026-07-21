<?php

namespace App\Modules\AI\Http;

use Illuminate\Http\JsonResponse;

/**
 * The shared degraded shapes (ai.md 5, CONVENTIONS.md AI-degraded rule). Every AI
 * endpoint returns HTTP 200 with data.status when disabled or deferred, never a
 * 4xx/5xx. 429 throttled is the only genuine error on sends.
 */
class DegradedResponse
{
    public static function disabled(): JsonResponse
    {
        return response()->json([
            'data' => [
                'status' => 'disabled',
                'message' => 'Connect CasaPro Intelligence to enable AI features.',
                'cta' => 'Connect CasaPro Intelligence',
            ],
        ], 200);
    }

    public static function deferred(): JsonResponse
    {
        return response()->json([
            'data' => [
                'status' => 'deferred',
                'message' => 'Queued for the overnight batch.',
            ],
        ], 200);
    }
}
