<?php

namespace App\Modules\AI\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AI\Http\DegradedResponse;
use App\Modules\AI\Http\Requests\TourMessageRequest;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ConversationEngine;
use App\Modules\AI\Support\AiUnavailableException;
use App\Modules\Core\Models\Estate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public tour concierge (tours.md, PLAYBOOK 7 feature 9). Session-tokened,
 * unauthenticated, estate resolved from the page slug. Shares the SSE and degraded
 * shape. Carries NO tenant tools (SECURITY.md b6 item 16): its session token can
 * never reach resident data. Answers strictly from tour facts; degrades to a
 * static contact card when no key is present.
 *
 * B5 owns the tour page opt-in, honeypot, and lead capture; this controller is the
 * AI seam. Wiring is filed in docs/qa/REQUESTS.md.
 */
class TourConciergeController extends Controller
{
    public function __construct(
        private AiGate $gate,
        private ConversationEngine $engine,
        private TenantContext $tenant,
    ) {}

    public function start(string $estateSlug): JsonResponse
    {
        $estate = Estate::where('slug', $estateSlug)->firstOrFail();
        $this->tenant->set($estate);

        if (! $this->gate->enabled()) {
            return DegradedResponse::disabled();
        }

        $token = Str::random(48);

        $conversation = AiConversation::create([
            'estate_id' => $estate->id,
            'user_id' => null,
            'surface' => 'tour',
            'status' => 'active',
            'session_token_hash' => hash('sha256', $token),
        ]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'surface' => 'tour',
                'session_token' => $token,
            ],
        ], 201);
    }

    public function message(TourMessageRequest $request, string $estateSlug, AiConversation $conversation): mixed
    {
        $estate = Estate::where('slug', $estateSlug)->firstOrFail();
        $this->tenant->set($estate);

        // Session-token gate: independent of any Policy.
        $provided = (string) $request->header('X-Tour-Session');
        if ($conversation->surface !== 'tour'
            || (int) $conversation->estate_id !== (int) $estate->id
            || ! hash_equals((string) $conversation->session_token_hash, hash('sha256', $provided))) {
            abort(403, 'Invalid tour session.');
        }

        if (! $this->gate->enabled()) {
            return DegradedResponse::disabled();
        }

        $content = (string) $request->input('content');
        $engine = $this->engine;

        return new StreamedResponse(function () use ($engine, $conversation, $content) {
            $emit = function (string $event, array $data): void {
                echo 'event: '.$event."\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
                @flush();
            };

            try {
                // Tour surface has a null caller and no tenant tools.
                $engine->respond($conversation, $content, null, $emit);
            } catch (AiUnavailableException $e) {
                $emit('error', ['code' => 'server_error', 'message' => 'AI is temporarily unavailable.']);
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
