<?php

namespace App\Modules\Messaging\Http\Resources;

use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Services\AttachmentService;

/**
 * Message wire shape (messaging.md 3). Deleted messages render a tombstone (body
 * null, deleted:true); attachments expose only short-TTL signed URLs, never paths.
 */
class MessageResource
{
    /** @return array<string,mixed> */
    public static function make(Message $message, int $viewerId): array
    {
        $deleted = $message->isDeleted();

        return [
            'id' => $message->id,
            'sender' => $message->sender_user_id ? [
                'user_id' => $message->sender_user_id,
                'name' => $message->sender?->name,
                'unit' => self::unitLabel($message),
            ] : null,
            'body' => $deleted ? null : $message->body,
            'deleted' => $deleted,
            'kind' => $message->kind,
            'reply_to' => self::replyTo($message),
            'mentions' => $message->mentions->map(fn ($m) => $m->is_everyone
                ? ['is_everyone' => true]
                : ['user_id' => $m->mentioned_user_id])->values()->all(),
            'attachments' => $deleted ? [] : $message->attachments->map(fn ($a) => [
                'id' => $a->id,
                'mime' => $a->mime,
                'bytes' => $a->bytes,
                'url' => app(AttachmentService::class)->signedUrl($a),
            ])->values()->all(),
            'reactions' => self::reactions($message, $viewerId),
            'edited_at' => $message->edited_at?->toIso8601String(),
            'pinned_at' => $message->pinned_at?->toIso8601String(),
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    private static function reactions(Message $message, int $viewerId): array
    {
        return $message->reactions
            ->groupBy('emoji')
            ->map(fn ($group, $emoji) => [
                'emoji' => $emoji,
                'count' => $group->count(),
                'me' => $group->contains('user_id', $viewerId),
            ])->values()->all();
    }

    /** @return array<string,mixed>|null */
    private static function replyTo(Message $message): ?array
    {
        if (! $message->reply_to_id) {
            return null;
        }
        $parent = $message->replyTo;
        if (! $parent) {
            return null;
        }
        $snippet = $parent->isDeleted() ? 'message deleted' : (string) $parent->body;

        return [
            'id' => $parent->id,
            'snippet' => mb_strimwidth($snippet, 0, 120, '...'),
            'author' => $parent->sender?->name,
        ];
    }

    private static function unitLabel(Message $message): ?string
    {
        if (! $message->sender_user_id) {
            return null;
        }
        $occ = UnitOccupancy::where('user_id', $message->sender_user_id)
            ->where('estate_id', $message->estate_id)
            ->where('status', 'active')
            ->with('unit')
            ->first();

        return $occ?->unit?->label;
    }
}
