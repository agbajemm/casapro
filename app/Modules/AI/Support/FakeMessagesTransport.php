<?php

namespace App\Modules\AI\Support;

/**
 * Scriptable transport for tests and local demos: no network, no live API
 * (SECURITY.md b6 item 18). Queue canned Messages responses; stream() replays the
 * final response's content as delta/tool events. Assertions can read $sent.
 */
class FakeMessagesTransport implements MessagesTransport
{
    /** @var array<int, array> */
    private array $queue = [];

    /** @var array<int, array> captured request payloads */
    public array $sent = [];

    public array $batchResults = [];

    public array $tokenCount = ['input_tokens' => 42];

    /** Queue a plain text reply. */
    public function queueText(string $text, array $usage = []): self
    {
        $this->queue[] = [
            'id' => 'msg_'.count($this->queue),
            'content' => [['type' => 'text', 'text' => $text]],
            'stop_reason' => 'end_turn',
            'usage' => array_merge(['input_tokens' => 100, 'output_tokens' => 20], $usage),
        ];

        return $this;
    }

    /** Queue a tool_use reply that halts the loop for tool execution. */
    public function queueToolUse(string $name, array $input, string $preamble = '', array $usage = []): self
    {
        $content = [];
        if ($preamble !== '') {
            $content[] = ['type' => 'text', 'text' => $preamble];
        }
        $content[] = ['type' => 'tool_use', 'id' => 'tu_'.count($this->queue), 'name' => $name, 'input' => $input];

        $this->queue[] = [
            'id' => 'msg_'.count($this->queue),
            'content' => $content,
            'stop_reason' => 'tool_use',
            'usage' => array_merge(['input_tokens' => 100, 'output_tokens' => 15], $usage),
        ];

        return $this;
    }

    public function send(array $payload): array
    {
        $this->sent[] = $payload;

        return $this->queue
            ? array_shift($this->queue)
            : ['id' => 'msg_empty', 'content' => [['type' => 'text', 'text' => '']], 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]];
    }

    public function stream(array $payload, callable $onEvent): array
    {
        $res = $this->send($payload);

        // Only text deltas are streamed here; tool running/done frames are emitted
        // by the executor around execution (the single source of truth).
        foreach ($res['content'] as $block) {
            if (($block['type'] ?? null) === 'text') {
                $onEvent('delta', ['text' => $block['text']]);
            }
        }

        return $res;
    }

    public function submitBatch(array $payload): array
    {
        $this->sent[] = $payload;

        return ['id' => 'batch_fake', 'processing_status' => 'in_progress', 'results_url' => null];
    }

    public function pollBatch(string $batchId): array
    {
        return ['id' => $batchId, 'processing_status' => 'ended', 'results_url' => 'https://fake/results'];
    }

    public function batchResults(string $resultsUrl): array
    {
        return $this->batchResults;
    }

    public function countTokens(array $payload): array
    {
        return $this->tokenCount;
    }
}
