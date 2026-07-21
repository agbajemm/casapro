<?php

namespace App\Modules\Messaging\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Building;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageMention;
use App\Modules\Messaging\Models\MessageReaction;
use App\Modules\Messaging\Models\MessageReport;
use App\Modules\Messaging\Services\ChannelMembershipService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * M14 demo data (B8 DoD): the General channel + a Tower A building channel, auto
 * memberships matching seeded occupancies, and a lively seeded conversation with
 * structured mentions, replies, reactions, one pinned message, and one reported
 * message feeding the moderation queue. Also seeds the membership-follows-
 * occupancy automation rules so live occupancy changes sync channel access.
 */
class MessagingSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);
        app(PermissionRegistrar::class)->setPermissionsTeamId($estate->id);

        $memberships = app(ChannelMembershipService::class);

        $manager = User::where('email', 'manager@harborpoint.test')->first();
        $admin = User::where('email', 'admin@harborpoint.test')->first();
        $residentA = User::where('email', 'resident1@harborpoint.test')->first();
        $residentB = User::where('email', 'resident2@harborpoint.test')->first();
        $residentC = User::where('email', 'resident3@harborpoint.test')->first();

        $general = $memberships->ensureGeneralChannel($estate->id);

        $tower = Building::withoutEstateScope()->where('estate_id', $estate->id)->where('name', 'Tower A')->first();
        $towerChannel = $tower
            ? $memberships->ensureBuildingChannel($estate->id, $tower->id, 'Tower A')
            : null;

        // Memberships mirror the seeded occupancies. Managers are channel admins.
        foreach ([$residentA, $residentB, $residentC] as $resident) {
            if ($resident) {
                $memberships->addMember($general, $resident->id, joinedVia: 'auto', notify: false);
            }
        }
        if ($manager) {
            $memberships->addMember($general, $manager->id, joinedVia: 'auto', role: 'channel_admin', notify: false);
        }
        if ($admin) {
            $memberships->addMember($general, $admin->id, joinedVia: 'auto', role: 'channel_admin', notify: false);
        }
        if ($towerChannel) {
            foreach ([$residentA, $residentB] as $resident) {
                if ($resident) {
                    $memberships->addMember($towerChannel, $resident->id, joinedVia: 'auto', notify: false);
                }
            }
            if ($manager) {
                $memberships->addMember($towerChannel, $manager->id, joinedVia: 'auto', role: 'channel_admin', notify: false);
            }
        }

        $this->seedConversation($estate, $general, $manager, $residentA, $residentB, $residentC);
        $this->seedAutomationRules($estate);

        app(TenantContext::class)->clear();
    }

    private function seedConversation(Estate $estate, Channel $general, ?User $manager, ?User $a, ?User $b, ?User $c): void
    {
        if (Message::where('channel_id', $general->id)->exists()) {
            return; // idempotent
        }
        if (! $manager || ! $a || ! $b) {
            return;
        }

        // A pinned welcome from the manager, with @everyone.
        $welcome = $this->message($estate, $general, $manager, 'Welcome to the Harbor Point community channel @everyone. House rules are pinned here.', pinnedAt: now()->subDays(3));
        MessageMention::create(['estate_id' => $estate->id, 'message_id' => $welcome->id, 'mentioned_user_id' => null, 'is_everyone' => true]);

        $q = $this->message($estate, $general, $a, 'Is the gym on the 4th floor open this weekend?', createdAt: now()->subDay());

        // A reply that mentions resident B (structured mention).
        $reply = $this->message($estate, $general, $manager, 'Yes, 6am to 10pm. @['.$b->id.'] can confirm the new access badge works.', replyToId: $q->id, createdAt: now()->subHours(20));
        MessageMention::create(['estate_id' => $estate->id, 'message_id' => $reply->id, 'mentioned_user_id' => $b->id, 'is_everyone' => false]);

        $thanks = $this->message($estate, $general, $b, 'Confirmed, badge works. Thanks!', createdAt: now()->subHours(19));

        // Reactions on the thanks message.
        foreach (array_filter([$a, $c, $manager]) as $i => $user) {
            MessageReaction::create([
                'estate_id' => $estate->id,
                'message_id' => $thanks->id,
                'user_id' => $user->id,
                'emoji' => ['thumbs_up', 'heart', 'clap'][$i] ?? 'thumbs_up',
            ]);
        }

        // A reported message feeding the moderation queue (open, AI-disabled triage).
        $spam = $this->message($estate, $general, $a, 'Cheap generators for sale, DM me for prices!!!', createdAt: now()->subHours(2));
        MessageReport::create([
            'estate_id' => $estate->id,
            'message_id' => $spam->id,
            'reporter_id' => $b->id,
            'reason' => 'Spam / advertising',
            'status' => 'open',
            'ai_triage' => ['status' => 'ai_disabled'],
        ]);
    }

    private function seedAutomationRules(Estate $estate): void
    {
        AutomationRule::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'trigger' => 'occupancy.created', 'name' => 'M14 join channels on occupancy activation'],
            [
                'status' => 'active',
                'conditions' => [],
                'actions' => [['type' => 'messaging.sync_membership']],
            ],
        );

        AutomationRule::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'trigger' => 'occupancy.closing', 'name' => 'M14 remove channels on occupancy close'],
            [
                'status' => 'active',
                'conditions' => [],
                'actions' => [['type' => 'messaging.remove_membership']],
            ],
        );
    }

    private function message(Estate $estate, Channel $channel, User $sender, string $body, ?int $replyToId = null, $createdAt = null, $pinnedAt = null): Message
    {
        return Message::create([
            'estate_id' => $estate->id,
            'channel_id' => $channel->id,
            'sender_user_id' => $sender->id,
            'body' => $body,
            'reply_to_id' => $replyToId,
            'kind' => 'user',
            'pinned_at' => $pinnedAt,
            'created_at' => $createdAt ?? now(),
        ]);
    }
}
