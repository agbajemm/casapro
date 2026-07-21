<?php

namespace App\Modules\Push\Console;

use App\Modules\Push\Services\MorningSummaryService;
use Illuminate\Console\Command;

/**
 * Delivers the quiet-hours morning summary (push.md Section 4). Scheduled at 07:00
 * Africa/Lagos via ScheduleRegistrar from PushServiceProvider; also runnable ad hoc
 * for the seed/demo. Idempotent: only users whose quiet window has ended are
 * summarized, so a mid-window run does nothing.
 */
class MorningSummaryCommand extends Command
{
    protected $signature = 'push:morning-summary';

    protected $description = 'Coalesce quiet-hours held pushes into one morning summary per user.';

    public function handle(MorningSummaryService $service): int
    {
        $count = $service->run();

        $this->info("Morning summary delivered to {$count} user(s).");

        return self::SUCCESS;
    }
}
