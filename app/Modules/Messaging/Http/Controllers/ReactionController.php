<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Http\Requests\ReactionRequest;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\ReactionPolicy;
use App\Modules\Messaging\Services\MessageService;
use Illuminate\Http\JsonResponse;

class ReactionController extends ApiController
{
    public function __construct(private MessageService $service) {}

    /** POST /messages/{id}/reactions: fixed emoji set; per-user toggle. */
    public function store(ReactionRequest $request, Message $message): JsonResponse
    {
        $this->gate('add', $message);

        $result = $this->service->toggleReaction($message, $request->user(), $request->emoji(), $message->channel);

        return $this->data([
            'emoji' => $request->emoji(),
            'count' => $result['count'],
            'me' => $result['added'],
        ]);
    }

    /** DELETE /messages/{id}/reactions: remove own reaction; body {emoji}. */
    public function destroy(ReactionRequest $request, Message $message): JsonResponse
    {
        $this->gate('remove', $message);

        $this->service->removeReaction($message, $request->user(), $request->emoji());

        return $this->data(['emoji' => $request->emoji(), 'me' => false]);
    }

    private function gate(string $ability, Message $message): void
    {
        if (! app(ReactionPolicy::class)->{$ability}($this->request()->user(), $message)) {
            abort(403, 'You are not a member of this channel.');
        }
    }

    private function request(): \Illuminate\Http\Request
    {
        return request();
    }
}
