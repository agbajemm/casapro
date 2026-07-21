<?php

namespace App\Modules\AI\Data;

/**
 * Immutable request envelope for a single Anthropic Messages call (PLAYBOOK 7).
 * Assembled by PromptAssembler; consumed by ClaudeClient.
 */
class AiRequest
{
    /**
     * @param  array<int, array<string,mixed>>  $systemBlocks  static-first, with cache_control on stable blocks
     * @param  array<int, array<string,mixed>>  $messages
     * @param  array<int, array<string,mixed>>|null  $tools
     */
    public function __construct(
        public readonly int $estateId,
        public readonly string $surface,
        public readonly string $model,
        public readonly int $maxTokens,
        public readonly array $systemBlocks,
        public readonly array $messages,
        public readonly ?array $tools = null,
        public readonly bool $longTtl = false,
        public readonly bool $batched = false,
    ) {}

    public function withMessages(array $messages): self
    {
        return new self(
            $this->estateId, $this->surface, $this->model, $this->maxTokens,
            $this->systemBlocks, $messages, $this->tools, $this->longTtl, $this->batched,
        );
    }

    public function withBatched(bool $batched = true): self
    {
        return new self(
            $this->estateId, $this->surface, $this->model, $this->maxTokens,
            $this->systemBlocks, $this->messages, $this->tools, $this->longTtl, $batched,
        );
    }

    /** The wire payload (system blocks already carry cache_control breakpoints). */
    public function toPayload(bool $stream = false): array
    {
        return array_filter([
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'system' => $this->systemBlocks,
            'messages' => $this->messages,
            'tools' => $this->tools,
            'stream' => $stream ?: null,
        ], fn ($v) => $v !== null);
    }
}
