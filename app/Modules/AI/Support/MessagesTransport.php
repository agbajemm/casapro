<?php

namespace App\Modules\AI\Support;

/**
 * The single wire seam to api.anthropic.com. ClaudeClient assembles the payload,
 * headers, retry policy and metering (per the Section 7 skeleton); this seam does
 * the actual transport so tests can substitute a fake and NEVER call the live API
 * (SECURITY.md b6 item 18). Only app/Modules/AI binds an implementation of this,
 * satisfying rule zero (only this module calls the provider).
 */
interface MessagesTransport
{
    /** POST /v1/messages, returns decoded JSON. */
    public function send(array $payload): array;

    /**
     * POST /v1/messages with stream:true. Invokes $onEvent($eventType, $data) for
     * each parsed SSE frame and returns the final assembled response JSON.
     */
    public function stream(array $payload, callable $onEvent): array;

    /** POST /v1/messages/batches. */
    public function submitBatch(array $payload): array;

    /** GET /v1/messages/batches/{id}. */
    public function pollBatch(string $batchId): array;

    /** GET the batch results (custom_id keyed, any order). */
    public function batchResults(string $resultsUrl): array;

    /** POST /v1/messages/count_tokens. */
    public function countTokens(array $payload): array;
}
