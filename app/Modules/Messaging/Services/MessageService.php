<?php

namespace App\Modules\Messaging\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Messaging\Automation\Events\ChannelMessagePosted;
use App\Modules\Messaging\Automation\Events\MessageMentioned;
use App\Modules\Messaging\Automation\Events\MessageReactionAdded;
use App\Modules\Messaging\Automation\Events\MessageRemovedByModerator;
use App\Modules\Messaging\Automation\Events\MessageReplied;
use App\Modules\Messaging\Automation\Events\MessageReported;
use App\Modules\Messaging\Contracts\ReportTriage;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageMention;
use App\Modules\Messaging\Models\MessageReaction;
use App\Modules\Messaging\Models\MessageReport;
use App\Modules\Messaging\Notifications\MentionedNotification;
use App\Modules\Messaging\Notifications\MessageRemovedNotification;
use App\Modules\Messaging\Notifications\RepliedNotification;
use App\Modules\Messaging\Realtime\RealtimeBroadcaster;

/**
 * Message lifecycle (A2, A3, messaging.md). Post is IDEMPOTENT by Idempotency-Key
 * (optimistic send reconciliation); edit is server-window enforced; delete is a
 * tombstone (soft) or an audited admin hard-delete; reactions are the fixed set;
 * every meaningful action drives the A2 notification matrix and, when enabled,
 * the realtime frames.
 */
class MessageService
{
    public function __construct(
        private AutomationDispatcher $automation,
        private AuditWriter $audit,
        private MentionValidator $mentions,
        private MessagingNotifier $notifier,
        private AttachmentService $attachments,
        private RealtimeBroadcaster $realtime,
        private ReportTriage $triage,
    ) {}

    /**
     * @param  array{body?:string, reply_to_id?:int|null, attachments?:array<int,string>, mentions?:array<int,int>, everyone?:bool, idempotency_key?:string|null}  $data
     * @return array{message:Message, meta:array{idempotent_replay:bool, dropped_mentions:array<int,int>}}
     */
    public function post(Channel $channel, User $sender, array $data, bool $everyoneAllowed = false): array
    {
        $key = $data['idempotency_key'] ?? null;

        if ($key) {
            $existing = Message::where('channel_id', $channel->id)
                ->where('sender_user_id', $sender->id)
                ->where('idempotency_key', $key)
                ->first();

            if ($existing) {
                return [
                    'message' => $existing,
                    'meta' => ['idempotent_replay' => true, 'dropped_mentions' => []],
                ];
            }
        }

        $replyToId = $this->resolveReplyTo($channel, $data['reply_to_id'] ?? null);

        $message = Message::create([
            'estate_id' => $channel->estate_id,
            'channel_id' => $channel->id,
            'sender_user_id' => $sender->id,
            'body' => $data['body'] ?? null,
            'reply_to_id' => $replyToId,
            'kind' => 'user',
            'idempotency_key' => $key,
        ]);

        // Attachments from prior upload tokens (SECURITY.md pipeline).
        foreach ($data['attachments'] ?? [] as $token) {
            $this->attachments->attachFromToken($message, $sender, (string) $token);
        }

        // Structured mentions, validated against current co-members.
        $partition = $this->mentions->partition($channel, $data['mentions'] ?? []);
        foreach ($partition['valid'] as $userId) {
            MessageMention::create([
                'estate_id' => $channel->estate_id,
                'message_id' => $message->id,
                'mentioned_user_id' => $userId,
                'is_everyone' => false,
            ]);
        }

        $everyone = ($data['everyone'] ?? false) && $everyoneAllowed;
        if ($everyone) {
            MessageMention::create([
                'estate_id' => $channel->estate_id,
                'message_id' => $message->id,
                'mentioned_user_id' => null,
                'is_everyone' => true,
            ]);

            $this->audit->write(
                action: 'messaging.everyone.fired',
                estateId: $channel->estate_id,
                actorId: $sender->id,
                subjectType: 'message',
                subjectId: $message->id,
                payload: ['channel_id' => $channel->id],
            );
        }

        $this->automation->dispatch(new ChannelMessagePosted($channel->estate_id, [
            'channel_id' => $channel->id,
            'message_id' => $message->id,
            'sender_user_id' => $sender->id,
            'is_reply' => $replyToId !== null,
            'mention_count' => count($partition['valid']),
            'everyone' => $everyone,
        ]));

        $this->notifyMentions($channel, $sender, $message, $partition['valid']);
        if ($everyone) {
            $this->notifyEveryone($channel, $sender, $message);
        }
        $this->notifyReply($channel, $sender, $message, $replyToId);

        $this->realtime->toChannel($channel->estate_id, $channel->id, 'message.created', [
            'id' => $message->id,
            'sender_user_id' => $sender->id,
            'created_at' => $message->created_at?->toIso8601String(),
        ]);

        return [
            'message' => $message,
            'meta' => ['idempotent_replay' => false, 'dropped_mentions' => $partition['dropped']],
        ];
    }

    public function edit(Message $message, string $body): Message
    {
        $message->update(['body' => $body, 'edited_at' => now()]);

        $this->realtime->toChannel($message->estate_id, $message->channel_id, 'message.updated', [
            'id' => $message->id,
            'edited_at' => $message->edited_at?->toIso8601String(),
        ]);

        return $message;
    }

    /** Author soft-delete: keep the row, render "message deleted". */
    public function softDelete(Message $message): Message
    {
        $message->update(['deleted_at' => now(), 'body' => null, 'pinned_at' => null]);

        $this->realtime->toChannel($message->estate_id, $message->channel_id, 'message.deleted', [
            'id' => $message->id, 'hard' => false,
        ]);

        return $message;
    }

    /** Channel-admin hard-delete for a policy violation: audited with a reason. */
    public function hardDelete(Message $message, User $actor, string $reason, Channel $channel): Message
    {
        $message->update(['deleted_at' => now(), 'body' => null, 'pinned_at' => null]);

        $this->audit->write(
            action: 'messaging.message.hard_deleted',
            estateId: $message->estate_id,
            actorId: $actor->id,
            subjectType: 'message',
            subjectId: $message->id,
            payload: ['reason' => $reason, 'channel_id' => $message->channel_id, 'author_id' => $message->sender_user_id],
        );

        $this->automation->dispatch(new MessageRemovedByModerator($message->estate_id, [
            'channel_id' => $message->channel_id,
            'message_id' => $message->id,
            'reason' => $reason,
        ]));

        if ($message->sender_user_id && $message->sender_user_id !== $actor->id) {
            $this->notifier->deliver($message->sender_user_id, new MessageRemovedNotification(
                $message->estate_id, $message->channel_id, $message->id, $channel->name,
            ), bypassesMute: true);
        }

        $this->realtime->toChannel($message->estate_id, $message->channel_id, 'message.deleted', [
            'id' => $message->id, 'hard' => true,
        ]);

        return $message;
    }

    /**
     * Toggle a reaction (add or remove). Returns the new counts for the emoji.
     *
     * @return array{added:bool, count:int}
     */
    public function toggleReaction(Message $message, User $user, string $emoji, Channel $channel): array
    {
        $existing = MessageReaction::where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('emoji', $emoji)
            ->first();

        if ($existing) {
            $existing->delete();
            $added = false;
        } else {
            MessageReaction::create([
                'estate_id' => $message->estate_id,
                'message_id' => $message->id,
                'user_id' => $user->id,
                'emoji' => $emoji,
            ]);
            $added = true;

            if ($message->sender_user_id && $message->sender_user_id !== $user->id) {
                $otherCount = MessageReaction::where('message_id', $message->id)
                    ->where('user_id', '!=', $message->sender_user_id)
                    ->distinct('user_id')->count('user_id') - 1;

                $this->notifier->reactionAdded(
                    ownerId: $message->sender_user_id,
                    estateId: $message->estate_id,
                    channelId: $message->channel_id,
                    messageId: $message->id,
                    channelName: $channel->name,
                    leadName: $user->name,
                    otherCount: max(0, $otherCount),
                );

                $this->automation->dispatch(new MessageReactionAdded($message->estate_id, [
                    'channel_id' => $message->channel_id,
                    'message_id' => $message->id,
                    'emoji' => $emoji,
                    'actor_user_id' => $user->id,
                ]));
            }
        }

        $count = MessageReaction::where('message_id', $message->id)->where('emoji', $emoji)->count();

        $this->realtime->toChannel($message->estate_id, $message->channel_id, 'reaction.changed', [
            'message_id' => $message->id, 'emoji' => $emoji, 'count' => $count, 'actor_user_id' => $user->id,
        ]);

        return ['added' => $added, 'count' => $count];
    }

    public function removeReaction(Message $message, User $user, string $emoji): void
    {
        MessageReaction::where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('emoji', $emoji)
            ->delete();

        $count = MessageReaction::where('message_id', $message->id)->where('emoji', $emoji)->count();
        $this->realtime->toChannel($message->estate_id, $message->channel_id, 'reaction.changed', [
            'message_id' => $message->id, 'emoji' => $emoji, 'count' => $count, 'actor_user_id' => $user->id,
        ]);
    }

    public function report(Message $message, User $reporter, string $reason): MessageReport
    {
        $report = MessageReport::create([
            'estate_id' => $message->estate_id,
            'message_id' => $message->id,
            'reporter_id' => $reporter->id,
            'reason' => $reason,
            'status' => 'open',
            'ai_triage' => $this->triage->classify((string) $message->body, $reason),
        ]);

        $this->automation->dispatch(new MessageReported($message->estate_id, [
            'channel_id' => $message->channel_id,
            'message_id' => $message->id,
            'report_id' => $report->id,
        ]));

        return $report;
    }

    /** Advance the read pointer; a lower id than the stored pointer is ignored. */
    public function advanceRead(Channel $channel, User $user, int $lastReadId): ChannelMember
    {
        $member = ChannelMember::where('channel_id', $channel->id)->where('user_id', $user->id)->firstOrFail();

        if ($lastReadId > (int) $member->last_read_message_id) {
            $member->update(['last_read_message_id' => $lastReadId]);

            $this->realtime->toUser($channel->estate_id, $user->id, 'read.advanced', [
                'channel_id' => $channel->id, 'last_read_message_id' => $lastReadId,
            ]);
        }

        return $member;
    }

    public function setPinned(Message $message, bool $pinned): Message
    {
        $message->update(['pinned_at' => $pinned ? now() : null]);

        return $message;
    }

    // --- notification helpers -------------------------------------------------

    private function notifyMentions(Channel $channel, User $sender, Message $message, array $userIds): void
    {
        foreach ($userIds as $userId) {
            if ($userId === $sender->id) {
                continue;
            }
            $this->notifier->deliver($userId, new MentionedNotification(
                $channel->estate_id, $channel->id, $message->id, $channel->name, $sender->name, false,
            ));
            $this->automation->dispatch(new MessageMentioned($channel->estate_id, [
                'channel_id' => $channel->id, 'message_id' => $message->id, 'user_id' => $userId,
            ]));
        }
    }

    private function notifyEveryone(Channel $channel, User $sender, Message $message): void
    {
        $override = (bool) data_get($channel->estate?->settings, 'community.everyone_overrides_mute', false);
        $senderIsManager = $this->senderIsManager($channel->estate_id, $sender->id);
        $bypassesMute = $override && $senderIsManager;

        $recipients = ChannelMember::where('channel_id', $channel->id)
            ->where('user_id', '!=', $sender->id)
            ->pluck('user_id');

        foreach ($recipients as $userId) {
            $this->notifier->deliver((int) $userId, new MentionedNotification(
                $channel->estate_id, $channel->id, $message->id, $channel->name, $sender->name, true,
            ), bypassesMute: $bypassesMute);
        }
    }

    private function notifyReply(Channel $channel, User $sender, Message $message, ?int $replyToId): void
    {
        if (! $replyToId) {
            return;
        }
        $parent = Message::find($replyToId);
        if (! $parent || ! $parent->sender_user_id || $parent->sender_user_id === $sender->id) {
            return;
        }
        $this->notifier->deliver($parent->sender_user_id, new RepliedNotification(
            $channel->estate_id, $channel->id, $message->id, $channel->name, $sender->name,
        ));
        $this->automation->dispatch(new MessageReplied($channel->estate_id, [
            'channel_id' => $channel->id, 'message_id' => $message->id, 'user_id' => $parent->sender_user_id,
        ]));
    }

    private function resolveReplyTo(Channel $channel, ?int $replyToId): ?int
    {
        if (! $replyToId) {
            return null;
        }

        return Message::where('channel_id', $channel->id)->whereKey($replyToId)->exists() ? $replyToId : null;
    }

    private function senderIsManager(int $estateId, int $userId): bool
    {
        $estate = \App\Modules\Core\Models\Estate::find($estateId);

        return $estate
            ? $estate->members()
                ->wherePivot('status', 'active')
                ->whereIn('role', ['estate_admin', 'estate_manager'])
                ->where('users.id', $userId)
                ->exists()
            : false;
    }
}
