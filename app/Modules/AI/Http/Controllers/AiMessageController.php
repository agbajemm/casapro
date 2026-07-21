<?php

namespace App\Modules\AI\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AI\Http\DegradedResponse;
use App\Modules\AI\Http\Requests\SendMessageRequest;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ConversationEngine;
use App\Modules\AI\Support\AiUnavailableException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * POST /ai/conversations/{conversation}/messages (ai.md, throttle.ai). Streams the
 * reply as text/event-stream in the exact CONVENTIONS.md format (delta, tool,
 * done with usage and optional deep_link, error). Disabled state returns the
 * disabled JSON shape, HTTP 200. A mid-stream failure emits event: error.
 */
class AiMessageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AiGate $gate, private ConversationEngine $engine) {}

    public function store(SendMessageRequest $request, AiConversation $conversation): mixed
    {
        $this->authorize('message', $conversation);

        if (! $this->gate->enabled()) {
            return DegradedResponse::disabled();
        }

        $content = $request->content();
        $user = $request->user();
        $engine = $this->engine;

        return new StreamedResponse(function () use ($engine, $conversation, $content, $user) {
            $emit = function (string $event, array $data): void {
                echo 'event: '.$event."\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                @flush();
            };

            try {
                $engine->respond($conversation, $content, $user, $emit);
            } catch (AiUnavailableException $e) {
                $emit('error', ['code' => 'server_error', 'message' => 'AI is temporarily unavailable. Please try again.']);
            } catch (\Throwable $e) {
                $emit('error', ['code' => 'server_error', 'message' => 'Something went wrong.']);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
