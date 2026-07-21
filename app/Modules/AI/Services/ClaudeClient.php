<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Data\AiRequest;
use App\Modules\AI\Data\AiResponse;
use App\Modules\AI\Support\AiUnavailableException;
use App\Modules\AI\Support\MessagesTransport;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The single Anthropic Messages client (PLAYBOOK 7 skeleton, implemented exactly
 * in shape). Reads config('ai.*'): headers, model, max_tokens, cached system
 * blocks, 60s/300s timeouts and 429/500/529 retry with backoff+jitter live in the
 * transport; this class owns payload assembly, the 6-round tool loop, the
 * per-estate circuit breaker, and metering to ai_usage_daily.
 *
 * The transport seam is what keeps tests off the live API (a fake is bound in
 * tests); only this module ever binds a real transport (rule zero).
 */
class ClaudeClient
{
    private const BREAKER_THRESHOLD = 5;

    private const BREAKER_TTL = 60; // seconds the circuit stays open

    public function __construct(
        private MessagesTransport $transport,
        private AiMeter $meter,
    ) {}

    /** Single non-streaming call (Section 7 skeleton `message`). */
    public function message(AiRequest $req): AiResponse
    {
        $res = $this->guarded($req->estateId, fn () => $this->transport->send($req->toPayload()));

        $this->meter->record($req->estateId, $req->surface, $req->model, $res['usage'] ?? [], $req->batched);

        return AiResponse::fromApi($res);
    }

    /** Streaming call (Section 7 skeleton `stream`): forwards deltas via $onEvent. */
    public function stream(AiRequest $req, callable $onEvent): AiResponse
    {
        $res = $this->guarded($req->estateId, fn () => $this->transport->stream($req->toPayload(true), $onEvent));

        $this->meter->record($req->estateId, $req->surface, $req->model, $res['usage'] ?? [], $req->batched);

        return AiResponse::fromApi($res);
    }

    /**
     * The tool loop, capped at config('ai.limits.max_tool_rounds') (6). Executes
     * tool_use blocks through $executor, which returns the tool_result content
     * string for each and may emit SSE tool frames via $onEvent. Every round is
     * metered. Money and permissions live in $executor, never here.
     *
     * @param  callable(string $name, array $input, string $id): array{content:string, is_error?:bool}  $executor
     */
    public function converse(AiRequest $req, callable $executor, ?callable $onEvent = null): AiResponse
    {
        $maxRounds = (int) config('ai.limits.max_tool_rounds', 6);
        $messages = $req->messages;
        $round = 0;

        while (true) {
            $current = $req->withMessages($messages);

            $response = $onEvent
                ? $this->stream($current, $onEvent)
                : $this->message($current);

            if ($response->stopReason() !== 'tool_use' || $round >= $maxRounds) {
                return $response;
            }

            // Append the assistant turn (its tool_use blocks) then each tool_result.
            $messages[] = ['role' => 'assistant', 'content' => $response->assistantContent()];

            $toolResults = [];
            foreach ($response->toolUses() as $use) {
                $out = $executor($use['name'], $use['input'], $use['id']);
                $toolResults[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $use['id'],
                    'content' => $out['content'],
                    'is_error' => $out['is_error'] ?? false,
                ];
            }

            $messages[] = ['role' => 'user', 'content' => $toolResults];
            $round++;
        }
    }

    public function countTokens(array $payload): int
    {
        $res = $this->transport->countTokens($payload);

        return (int) ($res['input_tokens'] ?? 0);
    }

    /** Submit a Message Batch (BatchDispatcher, PLAYBOOK 7B.2). */
    public function submitBatch(array $payload): array
    {
        return $this->transport->submitBatch($payload);
    }

    /** Poll a batch until processing_status "ended", then return its results. */
    public function collectBatch(string $batchId, int $maxPolls = 1): array
    {
        if ($batchId === '') {
            return [];
        }

        for ($i = 0; $i < max(1, $maxPolls); $i++) {
            $status = $this->transport->pollBatch($batchId);

            if (($status['processing_status'] ?? null) === 'ended') {
                return $this->transport->batchResults($status['results_url'] ?? '');
            }
        }

        return [];
    }

    /** Per-estate circuit breaker around the transport (PLAYBOOK 7 resilience). */
    private function guarded(int $estateId, callable $call): array
    {
        $key = "ai:breaker:{$estateId}";

        if ((int) Cache::get($key, 0) >= self::BREAKER_THRESHOLD) {
            throw new AiUnavailableException('AI is temporarily unavailable for this estate.');
        }

        try {
            $result = $call();
            Cache::forget($key);

            return $result;
        } catch (Throwable $e) {
            Cache::put($key, (int) Cache::get($key, 0) + 1, self::BREAKER_TTL);
            throw new AiUnavailableException('AI request failed: '.$e->getMessage(), previous: $e);
        }
    }
}
