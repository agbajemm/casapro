<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * php artisan audit:anchor [--date=YYYY-MM-DD]  (SECURITY.md Section 11).
 *
 * Writes a daily anchor row capturing the last row_hash of the target day (the
 * previous day by default, Africa/Lagos) and its row id. The anchor is itself a
 * chained audit row so it cannot be forged, and it lets verification bound its
 * work and detect truncation of the tail. Scheduled at 00:05 Africa/Lagos by
 * ScheduleRegistrar; the orchestrator wires the registration line.
 */
class AuditAnchorCommand extends Command
{
    protected $signature = 'audit:anchor {--date= : The day to anchor (YYYY-MM-DD, Africa/Lagos). Defaults to yesterday.}';

    protected $description = 'Write the daily audit anchor row for the previous day.';

    public function handle(AuditWriter $writer): int
    {
        $day = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Africa/Lagos')
            : Carbon::now('Africa/Lagos')->subDay();

        $startUtc = $day->copy()->startOfDay()->utc();
        $endUtc = $day->copy()->endOfDay()->utc();

        $last = AuditLog::whereBetween('created_at', [$startUtc, $endUtc])
            ->where('action', '!=', 'audit.daily_anchor')
            ->orderByDesc('id')
            ->first();

        if (! $last) {
            $this->info("No audit rows for {$day->toDateString()}; nothing to anchor.");

            return self::SUCCESS;
        }

        $anchor = $writer->write(
            action: 'audit.daily_anchor',
            actorKind: 'system',
            subjectType: 'audit_log',
            subjectId: $last->id,
            payload: [
                'anchored_date' => $day->toDateString(),
                'last_row_id' => (int) $last->id,
                'last_row_hash' => $last->row_hash,
            ],
        );

        $this->info("Anchored {$day->toDateString()} at row {$last->id} (anchor row {$anchor->id}).");

        return self::SUCCESS;
    }
}
