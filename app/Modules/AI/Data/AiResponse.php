<?php

namespace App\Modules\AI\Data;

/**
 * Parsed Anthropic Messages response. Exposes text(), toolUses(), stopReason(),
 * usage() exactly as the Section 7 skeleton promises.
 */
class AiResponse
{
    /** @param array<int,array<string,mixed>> $content */
    public function __construct(
        public readonly array $content = [],
        public readonly ?string $stopReason = null,
        public readonly array $usage = [],
        public readonly ?string $id = null,
    ) {}

    public static function fromApi(array $res): self
    {
        return new self(
            content: $res['content'] ?? [],
            stopReason: $res['stop_reason'] ?? null,
            usage: $res['usage'] ?? [],
            id: $res['id'] ?? null,
        );
    }

    public function text(): string
    {
        return collect($this->content)
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');
    }

    /** @return array<int, array{id:string, name:string, input:array}> */
    public function toolUses(): array
    {
        return collect($this->content)
            ->where('type', 'tool_use')
            ->map(fn ($b) => [
                'id' => $b['id'] ?? '',
                'name' => $b['name'] ?? '',
                'input' => $b['input'] ?? [],
            ])
            ->values()
            ->all();
    }

    public function stopReason(): ?string
    {
        return $this->stopReason;
    }

    public function usage(): array
    {
        return $this->usage;
    }

    /** The assistant content block array, for appending to the running messages. */
    public function assistantContent(): array
    {
        return $this->content;
    }
}
