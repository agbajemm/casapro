<?php

namespace App\Modules\Payments\Http\Middleware;

use App\Modules\Core\Services\AuditWriter;
use App\Modules\Payments\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces replay-safe money and credential mutations (SECURITY.md 8). The
 * Idempotency-Key header (UUID) is required on the routes this middleware guards.
 *
 * key_hash = sha256(key + user_id + route). request_hash pins the normalized body.
 * - First call: reserve the key, run the action, store the response, return it.
 * - Replay (same key, same body) within 24h: return the stored response with
 *   meta.idempotent_replay: true.
 * - Same key, different body: 409 idempotency_replay (never a second execution).
 */
class EnsureIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! $key || ! preg_match('/^[A-Za-z0-9\-]{8,64}$/', $key)) {
            return $this->error('validation_failed', 'A valid Idempotency-Key header is required.', 422, [
                'idempotency_key' => 'required',
            ]);
        }

        $userId = $request->user()?->id;
        $route = $request->method().' '.$request->path();
        $keyHash = hash('sha256', $key.'|'.($userId ?? 'guest').'|'.$route);
        $requestHash = hash('sha256', AuditWriter::canonicalJson($request->all()));

        $existing = IdempotencyKey::where('key_hash', $keyHash)->first();

        if ($existing) {
            if ($existing->request_hash !== $requestHash) {
                return $this->error('idempotency_replay', 'This Idempotency-Key was used with a different request body.', 409);
            }

            if ($existing->response_status !== null) {
                return $this->replay($existing);
            }

            // In-flight duplicate before the first response was stored.
            return $this->error('conflict', 'A request with this Idempotency-Key is still processing.', 409);
        }

        // Reserve the key. A unique index on key_hash serializes concurrent first calls.
        try {
            $record = IdempotencyKey::create([
                'key_hash' => $keyHash,
                'user_id' => $userId,
                'route' => $route,
                'request_hash' => $requestHash,
                'locked_at' => now(),
            ]);
        } catch (QueryException $e) {
            $record = IdempotencyKey::where('key_hash', $keyHash)->first();

            if ($record && $record->response_status !== null && $record->request_hash === $requestHash) {
                return $this->replay($record);
            }

            return $this->error('conflict', 'A request with this Idempotency-Key is still processing.', 409);
        }

        $response = $next($request);

        if ($response instanceof JsonResponse && $response->getStatusCode() < 500) {
            $record->forceFill([
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getData(true),
            ])->save();
        } else {
            // Do not persist a server error: allow a genuine retry.
            DB::table('idempotency_keys')->where('id', $record->id)->delete();
        }

        return $response;
    }

    private function replay(IdempotencyKey $record): JsonResponse
    {
        $body = $record->response_body ?? [];
        $body['meta'] = array_merge($body['meta'] ?? [], ['idempotent_replay' => true]);

        return response()->json($body, $record->response_status);
    }

    private function error(string $code, string $message, int $status, array $fields = []): JsonResponse
    {
        return response()->json([
            'error' => array_filter([
                'code' => $code,
                'message' => $message,
                'fields' => $fields ?: null,
            ]),
        ], $status);
    }
}
