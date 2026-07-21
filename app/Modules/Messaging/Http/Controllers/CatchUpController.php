<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Contracts\CatchUpSummarizer;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /channels/{id}/catch-up (messaging.md 3). Summarizes the caller's unread
 * with a lean message DTO; degrades to HTTP 200 status:ai_disabled with no API
 * key (CONVENTIONS.md). Message content leaves the module only through this
 * explicit flow (A5, checklist 14).
 */
class CatchUpController extends ApiController
{
    public function __construct(private CatchUpSummarizer $summarizer) {}

    public function store(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('catchUp', $channel);

        $member = ChannelMember::where('channel_id', $channel->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $unread = Message::where('channel_id', $channel->id)
            ->whereNull('deleted_at')
            ->where('id', '>', (int) $member->last_read_message_id)
            ->where('kind', 'user')
            ->with('sender')
            ->orderBy('id')
            ->limit(200)
            ->get();

        // Lean DTO only (no attachments, no ids beyond what is needed).
        $dto = $unread->map(fn (Message $m) => [
            'sender' => $m->sender?->name ?? 'Member',
            'body' => (string) $m->body,
            'at' => $m->created_at?->toIso8601String(),
        ])->all();

        $result = $this->summarizer->summarize($channel->id, $dto);

        return $this->data($result);
    }
}
