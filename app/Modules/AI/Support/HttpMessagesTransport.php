<?php

namespace App\Modules\AI\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;

/**
 * The live Anthropic transport (PLAYBOOK 7 skeleton): x-api-key,
 * anthropic-version 2023-06-01, content-type json, 60s timeout (300s streaming),
 * retry 429/500/529 with exponential backoff plus jitter (max 3). This is the
 * ONLY class in the codebase that speaks to api.anthropic.com; the CI grep gate
 * (SECURITY.md b6 item 1) keys off that fact.
 */
class HttpMessagesTransport implements MessagesTransport
{
    public function __construct(private HttpFactory $http) {}

    public function send(array $payload): array
    {
        return $this->client()->post(config('ai.endpoint'), $payload)->throw()->json();
    }

    public function stream(array $payload, callable $onEvent): array
    {
        $payload['stream'] = true;

        $response = $this->client(streaming: true)
            ->withOptions(['stream' => true])
            ->post(config('ai.endpoint'), $payload)
            ->throw();

        return (new SseParser)->consume($response->toPsrResponse()->getBody(), $onEvent);
    }

    public function submitBatch(array $payload): array
    {
        return $this->client()->post(config('ai.batch_endpoint'), $payload)->throw()->json();
    }

    public function pollBatch(string $batchId): array
    {
        return $this->client()->get(config('ai.batch_endpoint').'/'.$batchId)->throw()->json();
    }

    public function batchResults(string $resultsUrl): array
    {
        $body = $this->client()->get($resultsUrl)->throw()->body();

        // Results are JSONL keyed by custom_id, possibly in any order.
        return collect(preg_split('/\r?\n/', trim($body)))
            ->filter()
            ->map(fn ($line) => json_decode($line, true))
            ->filter()
            ->values()
            ->all();
    }

    public function countTokens(array $payload): array
    {
        return $this->client()->post(config('ai.count_tokens_endpoint'), $payload)->throw()->json();
    }

    private function client(bool $streaming = false): PendingRequest
    {
        $timeout = $streaming ? (int) config('ai.limits.stream_timeout', 300) : (int) config('ai.limits.timeout', 60);
        $maxRetries = (int) config('ai.limits.max_retries', 3);

        return $this->http
            ->withHeaders([
                'x-api-key' => (string) config('ai.key'),
                'anthropic-version' => (string) config('ai.version_header'),
                'content-type' => 'application/json',
            ])
            ->timeout($timeout)
            ->retry($maxRetries, function (int $attempt) {
                // Exponential backoff (ms) with jitter.
                return (int) (500 * (2 ** ($attempt - 1)) + random_int(0, 250));
            }, function ($exception) {
                $status = $exception->response?->status();

                return in_array($status, [429, 500, 529], true) || $exception instanceof ConnectionException;
            }, throw: true);
    }
}
