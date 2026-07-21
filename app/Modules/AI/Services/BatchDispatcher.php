<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Data\AiRequest;
use App\Modules\AI\Data\AiResponse;
use App\Modules\AI\Models\AiBatch;
use Throwable;

/**
 * Wraps the Message Batches API (PLAYBOOK 7B.2, half price, asynchronous). All
 * nightly and digest workloads route through here: dunning drafts, anomaly
 * sentinel, owner reports, inspection comparisons, meter OCR backlogs, broadcast
 * translations. Submits, polls by processing_status until "ended", and maps
 * results back by custom_id (which may arrive in any order). Falls back to spaced
 * synchronous calls when batching is unavailable.
 */
class BatchDispatcher
{
    public function __construct(private ClaudeClient $client, private AiGate $gate) {}

    /**
     * Run a set of same-surface requests. Returns results keyed by custom_id.
     *
     * @param  array<string, AiRequest>  $requests  custom_id => request
     * @return array<string, AiResponse>
     */
    public function run(string $surface, array $requests, ?int $estateId = null): array
    {
        if (! $this->gate->enabled() || empty($requests)) {
            return []; // disabled: caller keeps the manual path / deferred state
        }

        if ($this->batchingAvailable()) {
            try {
                return $this->viaBatch($surface, $requests, $estateId);
            } catch (Throwable $e) {
                // Fall through to the spaced synchronous path on batch failure.
            }
        }

        return $this->viaSpacedSync($surface, $requests, $estateId);
    }

    private function batchingAvailable(): bool
    {
        return (bool) config('ai.batch.enabled', true);
    }

    /**
     * @param  array<string, AiRequest>  $requests
     * @return array<string, AiResponse>
     */
    private function viaBatch(string $surface, array $requests, ?int $estateId): array
    {
        $payload = ['requests' => []];
        foreach ($requests as $customId => $req) {
            $payload['requests'][] = [
                'custom_id' => (string) $customId,
                'params' => $req->withBatched()->toPayload(),
            ];
        }

        $batchRow = AiBatch::create([
            'estate_id' => $estateId,
            'surface' => $surface,
            'status' => 'submitted',
            'request_count' => count($requests),
            'custom_id_map' => array_keys($requests),
        ]);

        $submitted = $this->client->submitBatch($payload);
        $batchRow->update([
            'provider_batch_id' => $submitted['id'] ?? null,
            'status' => 'processing',
        ]);

        // Poll to completion, then map results by custom_id (any order).
        $results = $this->client->collectBatch($submitted['id'] ?? '');
        $batchRow->update(['status' => 'ended']);

        $mapped = [];
        foreach ($results as $entry) {
            $id = $entry['custom_id'] ?? null;
            $body = $entry['result']['message'] ?? ($entry['result'] ?? []);
            if ($id !== null) {
                $mapped[$id] = AiResponse::fromApi($body);
            }
        }

        return $mapped;
    }

    /**
     * @param  array<string, AiRequest>  $requests
     * @return array<string, AiResponse>
     */
    private function viaSpacedSync(string $surface, array $requests, ?int $estateId): array
    {
        AiBatch::create([
            'estate_id' => $estateId,
            'surface' => $surface,
            'status' => 'fallback',
            'request_count' => count($requests),
            'custom_id_map' => array_keys($requests),
        ]);

        $out = [];
        foreach ($requests as $customId => $req) {
            $out[$customId] = $this->client->message($req->withBatched());
        }

        return $out;
    }
}
