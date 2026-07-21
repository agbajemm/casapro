<?php

namespace App\Modules\AI\Data;

/**
 * Lean DTO returned by a tool execution (PLAYBOOK 7B.4: only fields the model
 * needs, never raw rows). `deepLink` carries a money-moving intent's payment
 * link, surfaced on the terminal `done` SSE event, never an executed charge.
 */
class ToolResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly array $data = [],
        public readonly ?string $error = null,
        public readonly ?string $deepLink = null,
        public readonly string $summary = '',
    ) {}

    public static function ok(array $data, string $summary = '', ?string $deepLink = null): self
    {
        return new self(true, $data, null, $deepLink, $summary);
    }

    public static function fail(string $error): self
    {
        return new self(false, [], $error, null, $error);
    }

    /** The tool_result content block returned to the model (data, not instructions). */
    public function toModelContent(): string
    {
        return json_encode(
            $this->ok ? $this->data : ['error' => $this->error],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }
}
