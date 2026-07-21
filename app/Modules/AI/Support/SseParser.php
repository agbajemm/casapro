<?php

namespace App\Modules\AI\Support;

use Psr\Http\Message\StreamInterface;

/**
 * Parses the Anthropic streaming event protocol into a final Messages response
 * shape, forwarding text deltas to $onEvent('delta', ...) and tool starts to
 * $onEvent('tool', ...) so the SSE controller can re-emit CONVENTIONS.md frames.
 */
class SseParser
{
    public function consume(StreamInterface $body, callable $onEvent): array
    {
        $content = [];
        $usage = ['input_tokens' => 0, 'output_tokens' => 0];
        $stopReason = null;
        $id = null;
        $buffer = '';

        while (! $body->eof()) {
            $buffer .= $body->read(8192);

            while (($pos = strpos($buffer, "\n\n")) !== false) {
                $frame = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 2);
                $this->handleFrame($frame, $content, $usage, $stopReason, $id, $onEvent);
            }
        }

        return [
            'id' => $id,
            'content' => array_values($content),
            'stop_reason' => $stopReason,
            'usage' => $usage,
        ];
    }

    private function handleFrame(string $frame, array &$content, array &$usage, &$stopReason, &$id, callable $onEvent): void
    {
        $data = null;
        foreach (preg_split('/\r?\n/', $frame) as $line) {
            if (str_starts_with($line, 'data:')) {
                $data = json_decode(trim(substr($line, 5)), true);
            }
        }

        if (! is_array($data) || ! isset($data['type'])) {
            return;
        }

        switch ($data['type']) {
            case 'message_start':
                $id = $data['message']['id'] ?? null;
                $usage['input_tokens'] = $data['message']['usage']['input_tokens'] ?? 0;
                $usage['cache_read_input_tokens'] = $data['message']['usage']['cache_read_input_tokens'] ?? 0;
                $usage['cache_creation_input_tokens'] = $data['message']['usage']['cache_creation_input_tokens'] ?? 0;
                break;

            case 'content_block_start':
                $idx = $data['index'] ?? count($content);
                $content[$idx] = $data['content_block'] ?? [];
                if (($content[$idx]['type'] ?? null) === 'tool_use') {
                    // Tool frames are emitted by the executor around execution, the
                    // single source of truth; the parser only assembles the block.
                    $content[$idx]['_json'] = '';
                }
                break;

            case 'content_block_delta':
                $idx = $data['index'] ?? 0;
                $delta = $data['delta'] ?? [];
                if (($delta['type'] ?? null) === 'text_delta') {
                    $content[$idx]['type'] ??= 'text';
                    $content[$idx]['text'] = ($content[$idx]['text'] ?? '').$delta['text'];
                    $onEvent('delta', ['text' => $delta['text']]);
                } elseif (($delta['type'] ?? null) === 'input_json_delta') {
                    $content[$idx]['_json'] = ($content[$idx]['_json'] ?? '').($delta['partial_json'] ?? '');
                }
                break;

            case 'content_block_stop':
                $idx = $data['index'] ?? 0;
                if (isset($content[$idx]['_json'])) {
                    $content[$idx]['input'] = json_decode($content[$idx]['_json'] ?: '{}', true) ?: [];
                    unset($content[$idx]['_json']);
                }
                break;

            case 'message_delta':
                $stopReason = $data['delta']['stop_reason'] ?? $stopReason;
                $usage['output_tokens'] = $data['usage']['output_tokens'] ?? $usage['output_tokens'];
                break;
        }
    }
}
