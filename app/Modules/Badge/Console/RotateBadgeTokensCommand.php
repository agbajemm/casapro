<?php

namespace App\Modules\Badge\Console;

use App\Modules\Badge\Models\Badge;
use App\Modules\Badge\Services\BadgeService;
use Illuminate\Console\Command;

/**
 * Daily badge token rotation (badge.md 6, SECURITY.md 8A.2). Scheduled at 02:00
 * Africa/Lagos behind casapro.features.badge.rotation_enabled (schedule name
 * reserved in ScheduleRegistrar). Rotates every active badge whose token rotation
 * is due, honoring the overlap grace so a rotation mid-scan does not deny a valid
 * badge. Bootstrap registration is filed in docs/qa/REQUESTS.md.
 */
class RotateBadgeTokensCommand extends Command
{
    protected $signature = 'badges:rotate-tokens {--all : Rotate every active badge regardless of due time}';

    protected $description = 'Rotate the HMAC-signed token on active resident badges';

    public function handle(BadgeService $service): int
    {
        $query = Badge::withoutEstateScope()->where('status', 'ACTIVE');

        if (! $this->option('all')) {
            $query->where(function ($q) {
                $q->whereNull('token_rotates_at')->orWhere('token_rotates_at', '<=', now());
            });
        }

        $count = 0;
        $query->orderBy('id')->chunkById(200, function ($badges) use ($service, &$count) {
            foreach ($badges as $badge) {
                $service->rotate($badge, force: true);
                $count++;
            }
        });

        $this->info("Rotated {$count} badge token(s).");

        return self::SUCCESS;
    }
}
