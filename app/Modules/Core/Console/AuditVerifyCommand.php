<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Services\AuditVerifier;
use Illuminate\Console\Command;

/**
 * php artisan audit:verify [--from=] [--to=] [--estate=]  (SECURITY.md Section 11).
 * Registered by the orchestrator via routes/console.php (see docs/qa/REQUESTS.md).
 */
class AuditVerifyCommand extends Command
{
    protected $signature = 'audit:verify {--from=} {--to=} {--estate=}';

    protected $description = 'Verify the append-only audit hash chain and daily anchors.';

    public function handle(AuditVerifier $verifier): int
    {
        $result = $verifier->verify(
            $this->option('from') ?: null,
            $this->option('to') ?: null,
            $this->option('estate') !== null ? (int) $this->option('estate') : null,
        );

        if ($result['ok']) {
            $this->info("OK {$result['rows']} rows");

            return self::SUCCESS;
        }

        $this->error("BROKEN at row id {$result['first_bad_id']}: {$result['reason']}");

        return self::FAILURE;
    }
}
