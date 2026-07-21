<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Http\Requests\ChannelNotificationPreferencesRequest;
use App\Modules\Messaging\Models\ChannelMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET/PUT /me/notification-preferences/channels (messaging.md 3). The base matrix
 * is owned by core.md; M14 adds ONLY per-channel new_messages levels, stored on
 * channel_members.notify_level. A caller can only set levels on channels it is a
 * member of. Product constants (quiet-by-default): mentions/replies immediate,
 * reactions coalesced.
 */
class NotificationPreferenceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $rows = ChannelMember::where('user_id', $request->user()->id)->get();

        $channels = [];
        foreach ($rows as $row) {
            $channels[(string) $row->channel_id] = [
                'new_messages' => $row->notify_level ?? 'digest_hourly',
                'muted_until' => $row->muted_until?->toIso8601String(),
            ];
        }

        return $this->data([
            'channels' => $channels,
            'reactions' => 'coalesced',
            'mentions' => 'immediate',
            'replies' => 'immediate',
        ]);
    }

    public function update(ChannelNotificationPreferencesRequest $request): JsonResponse
    {
        $userId = $request->user()->id;

        foreach ($request->channelLevels() as $channelId => $level) {
            ChannelMember::where('channel_id', $channelId)
                ->where('user_id', $userId)
                ->update(['notify_level' => $level]);
        }

        return $this->index($request);
    }
}
