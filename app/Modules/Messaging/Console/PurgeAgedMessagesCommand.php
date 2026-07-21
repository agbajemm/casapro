<?php

namespace App\Modules\Messaging\Console;

use App\Modules\Core\Models\Estate;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageAttachment;
use App\Modules\Messaging\Models\MessageMention;
use App\Modules\Messaging\Models\MessageReaction;
use App\Modules\Messaging\Models\MessageReport;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;

/**
 * Estate-level retention purge (A5, checklist 16). Removes messages older than
 * the estate retention setting (community.retention_months, default 24) and their
 * dependent rows. Registered on the ScheduleRegistrar behind a daily run.
 */
class PurgeAgedMessagesCommand extends Command
{
    protected $signature = 'messaging:purge {--estate= : Limit to one estate id}';

    protected $description = 'Purge M14 messages older than the estate retention window.';

    public function handle(TenantContext $tenant): int
    {
        $estates = $this->option('estate')
            ? Estate::where('id', (int) $this->option('estate'))->get()
            : Estate::all();

        $total = 0;

        foreach ($estates as $estate) {
            $tenant->set($estate);

            $months = (int) data_get($estate->settings, 'community.retention_months', 24);
            $cutoff = now()->subMonths(max(1, $months));

            $ids = Message::where('estate_id', $estate->id)
                ->where('created_at', '<', $cutoff)
                ->pluck('id');

            if ($ids->isEmpty()) {
                continue;
            }

            MessageReaction::whereIn('message_id', $ids)->delete();
            MessageMention::whereIn('message_id', $ids)->delete();
            MessageAttachment::whereIn('message_id', $ids)->delete();
            MessageReport::whereIn('message_id', $ids)->delete();
            $total += Message::whereIn('id', $ids)->delete();
        }

        $tenant->clear();

        $this->info("Purged {$total} aged messages.");

        return self::SUCCESS;
    }
}
