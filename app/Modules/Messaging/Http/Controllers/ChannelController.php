<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Http\Requests\MuteRequest;
use App\Modules\Messaging\Http\Requests\ReadRequest;
use App\Modules\Messaging\Http\Requests\StoreChannelRequest;
use App\Modules\Messaging\Http\Resources\ChannelResource;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Services\ChannelMembershipService;
use App\Modules\Messaging\Services\MessageService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChannelController extends ApiController
{
    public function __construct(
        private ChannelMembershipService $memberships,
        private MessageService $messages,
    ) {}

    /** GET /channels: mine only, with unread counts. */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Channel::class);

        $userId = $request->user()->id;
        $memberRows = ChannelMember::where('user_id', $userId)->get()->keyBy('channel_id');

        $channels = Channel::whereIn('id', $memberRows->keys())
            ->where('status', 'active')
            ->get()
            ->map(fn (Channel $c) => ChannelResource::make($c, $memberRows->get($c->id)))
            ->sortByDesc('last_message_at')
            ->values();

        return $this->data($channels);
    }

    /** POST /channels: manager, or resident when the estate setting allows. */
    public function store(StoreChannelRequest $request): JsonResponse
    {
        $this->authorize('create', Channel::class);

        $estateId = app(TenantContext::class)->id();

        $channel = Channel::create([
            'estate_id' => $estateId,
            'type' => 'group',
            'name' => $request->name(),
            'created_by' => $request->user()->id,
            'status' => 'active',
        ]);

        // Creator becomes channel admin; requested members are added.
        $this->memberships->addMember($channel, $request->user()->id, joinedVia: 'manual', role: 'channel_admin', notify: false);
        foreach ($request->memberIds() as $userId) {
            if ($userId !== $request->user()->id) {
                $this->memberships->addMember($channel, $userId, joinedVia: 'manual');
            }
        }

        $member = $channel->memberFor($request->user()->id);

        return $this->data(ChannelResource::detail($channel->refresh(), $member), status: 201);
    }

    /** GET /channels/{id}: detail + my membership + settings. */
    public function show(Request $request, Channel $channel): JsonResponse
    {
        $this->authorize('view', $channel);

        $member = $channel->memberFor($request->user()->id);

        return $this->data(ChannelResource::detail($channel, $member));
    }

    /** POST /channels/{id}/read: advance the last_read pointer. */
    public function read(ReadRequest $request, Channel $channel): JsonResponse
    {
        $this->authorize('read', $channel);

        $member = $this->messages->advanceRead($channel, $request->user(), $request->lastReadId());

        return $this->data([
            'last_read_message_id' => $member->last_read_message_id,
            'unread' => 0,
        ]);
    }

    /** POST /channels/{id}/mute: 8h | 1w | forever | off. */
    public function mute(MuteRequest $request, Channel $channel): JsonResponse
    {
        $this->authorize('mute', $channel);

        $member = ChannelMember::where('channel_id', $channel->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $mutedUntil = match ($request->duration()) {
            '8h' => now()->addHours(8),
            '1w' => now()->addWeek(),
            'forever' => now()->addYears(100),
            'off' => null,
            default => null,
        };

        $member->update(['muted_until' => $mutedUntil]);

        return $this->data(['muted_until' => $member->muted_until?->toIso8601String()]);
    }
}
