<?php

use App\Modules\Messaging\Models\ChannelMember;
use Illuminate\Support\Facades\Broadcast;

/*
 * Orchestrator-owned realtime channel authorization (CONVENTIONS.md realtime
 * section). Effective only when realtime.enabled; the broadcasters are
 * flag-guarded no-ops otherwise.
 */

// Personal channel: the caller is the addressed user.
Broadcast::channel('estate.{estateId}.user.{userId}', function ($user, int $estateId, int $userId) {
    return $user->id === $userId && $user->belongsToEstate($estateId);
});

// M14 chat channel: the caller is an active channel member.
Broadcast::channel('estate.{estateId}.channel.{channelId}', function ($user, int $estateId, int $channelId) {
    return ChannelMember::withoutEstateScope()
        ->where('estate_id', $estateId)
        ->where('channel_id', $channelId)
        ->where('user_id', $user->id)
        ->exists();
});

// Console-wide estate channel: any active member (staff surfaces filter further).
Broadcast::channel('estate.{estateId}', function ($user, int $estateId) {
    return $user->belongsToEstate($estateId);
});
