<?php

namespace App\Modules\Messaging\Jobs;

use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Notifications\ChannelDigestNotification;
use App\Support\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * New-message chatter email digest (A2, quiet-by-default). Default cadence is
 * hourly during 7:00 to 22:00 Africa/Lagos; a daily run serves members who chose
 * digest_daily. new_messages defaults to digest_hourly; per-channel notify_level
 * overrides to immediate/digest_daily/off. In-app is the immediate unread badge;
 * this is only the email rail, and it never emails a muted channel.
 */
class DispatchChannelDigests implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @param 'hourly'|'daily' $cadence */
    public function __construct(public string $cadence = 'hourly') {}

    public function handle(NotificationWriter $writer, TenantContext $tenant): void
    {
        $wantLevel = $this->cadence === 'daily' ? 'digest_daily' : 'digest_hourly';

        foreach (Estate::all() as $estate) {
            $tenant->set($estate);

            $channels = Channel::where('estate_id', $estate->id)->where('status', 'active')->get();

            foreach ($channels as $channel) {
                $members = ChannelMember::where('channel_id', $channel->id)->get();

                foreach ($members as $member) {
                    // Default (null) chatter cadence is hourly.
                    $level = $member->notify_level ?? 'digest_hourly';
                    if ($level !== $wantLevel) {
                        continue;
                    }
                    if ($member->isMuted()) {
                        continue;
                    }

                    $unread = Message::where('channel_id', $channel->id)
                        ->whereNull('deleted_at')
                        ->where('id', '>', (int) $member->last_read_message_id)
                        ->where('sender_user_id', '!=', $member->user_id)
                        ->count();

                    if ($unread <= 0) {
                        continue;
                    }

                    $notice = new ChannelDigestNotification($estate->id, $channel->id, $channel->name, $unread, $this->cadence);
                    $writer->push(
                        user: $member->user_id,
                        category: $notice->category(),
                        title: $notice->title(),
                        body: $notice->body(),
                        deepLink: $notice->deepLink(),
                        estateId: $estate->id,
                        email: true,
                    );
                }
            }
        }

        $tenant->clear();
    }
}
