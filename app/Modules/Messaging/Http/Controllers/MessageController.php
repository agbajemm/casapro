<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Http\Requests\DeleteMessageRequest;
use App\Modules\Messaging\Http\Requests\EditMessageRequest;
use App\Modules\Messaging\Http\Requests\PostMessageRequest;
use App\Modules\Messaging\Http\Resources\MessageResource;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\MessagePolicy;
use App\Modules\Messaging\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends ApiController
{
    public function __construct(private MessageService $service) {}

    /** GET /channels/{id}/messages: ?cursor (history desc) or ?after_id (delta asc). */
    public function index(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('viewAny', [Message::class, $channel]);

        $viewerId = $request->user()->id;
        $with = ['sender', 'mentions', 'reactions', 'attachments', 'replyTo.sender'];

        if ($request->filled('after_id')) {
            $rows = Message::where('channel_id', $channel->id)
                ->where('id', '>', (int) $request->query('after_id'))
                ->with($with)
                ->orderBy('id')
                ->limit(100)
                ->get();

            return $this->data($rows->map(fn ($m) => MessageResource::make($m, $viewerId))->all());
        }

        $perPage = min((int) $request->query('per_page', 25), 100);
        $page = Message::where('channel_id', $channel->id)
            ->with($with)
            ->orderByDesc('id')
            ->cursorPaginate($perPage);

        return $this->paginated($page, fn ($m) => MessageResource::make($m, $viewerId));
    }

    /** POST /channels/{id}/messages: IDEMPOTENT; mentions parsed; @everyone gated. */
    public function store(PostMessageRequest $request, Channel $channel): JsonResponse
    {
        $this->authorize('create', [Message::class, $channel]);

        $payload = $request->payload();

        $everyoneAllowed = false;
        if ($payload['everyone']) {
            if (! app(MessagePolicy::class)->everyone($request->user(), $channel)) {
                abort(403, 'Only a channel admin can notify everyone.');
            }
            $everyoneAllowed = true;
        }

        $this->enforceSlowMode($channel, $request->user()->id);

        $result = $this->service->post($channel, $request->user(), $payload, $everyoneAllowed);

        $status = $result['meta']['idempotent_replay'] ? 200 : 201;

        return $this->data(
            MessageResource::make($result['message']->load(['sender', 'mentions', 'reactions', 'attachments', 'replyTo.sender']), $request->user()->id),
            meta: $result['meta'],
            status: $status,
        );
    }

    /** PATCH /messages/{id}: author only, 15-minute window server-enforced. */
    public function update(EditMessageRequest $request, Message $message): JsonResponse
    {
        $this->authorize('update', $message);

        if ($message->isDeleted()) {
            return $this->error('not_found', 'This message no longer exists.', status: 404);
        }

        if (! $message->withinEditWindow()) {
            return $this->error('conflict', 'The 15-minute edit window has closed.', status: 409);
        }

        $message = $this->service->edit($message, $request->body());

        return $this->data(MessageResource::make(
            $message->load(['sender', 'mentions', 'reactions', 'attachments', 'replyTo.sender']),
            $request->user()->id,
        ));
    }

    /** DELETE /messages/{id}: author soft-delete, or channel_admin hard-delete. */
    public function destroy(DeleteMessageRequest $request, Message $message): JsonResponse
    {
        $this->authorize('delete', $message);

        $channel = $message->channel;

        if ($request->isHard()) {
            if (! app(MessagePolicy::class)->pin($request->user(), $message)) {
                abort(403, 'Only a channel admin can hard-delete a message.');
            }
            $this->service->hardDelete($message, $request->user(), (string) $request->reason(), $channel);

            return $this->data(['id' => $message->id, 'hard' => true, 'reason' => $request->reason()]);
        }

        $this->service->softDelete($message);

        return $this->data(['id' => $message->id, 'hard' => false]);
    }

    private function enforceSlowMode(Channel $channel, int $userId): void
    {
        if ($channel->slow_mode_seconds <= 0) {
            return;
        }

        $recent = Message::where('channel_id', $channel->id)
            ->where('sender_user_id', $userId)
            ->where('created_at', '>', now()->subSeconds($channel->slow_mode_seconds))
            ->exists();

        if ($recent) {
            abort(429, 'Slow mode is on for this channel. Please wait before posting again.');
        }
    }
}
