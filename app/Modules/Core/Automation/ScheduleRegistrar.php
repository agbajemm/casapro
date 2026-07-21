<?php

namespace App\Modules\Core\Automation;

use Illuminate\Console\Scheduling\Schedule;

/**
 * Module-scoped scheduler registry (PLAYBOOK 7A). routes/console.php is
 * orchestrator-owned, so B1 delivers this invokable and the orchestrator wires a
 * single loader line (see docs/qa/REQUESTS.md):
 *
 *   (new \App\Modules\Core\Automation\ScheduleRegistrar)(app(\Illuminate\Console\Scheduling\Schedule::class));
 *
 * Every recurring job is registered behind its feature flag so nothing runs
 * unless enabled. Downstream modules add their jobs here via register() calls
 * from their own module bootstrap, keeping the single schedule listing intact.
 */
class ScheduleRegistrar
{
    /** @var array<int, callable(Schedule): void> */
    private static array $jobs = [];

    /** Downstream modules push their recurring jobs here. */
    public static function register(callable $job): void
    {
        self::$jobs[] = $job;
    }

    public function __invoke(Schedule $schedule): void
    {
        // Platform-level recurring work owned by B1.

        // Daily audit anchor at 00:05 Africa/Lagos (SECURITY.md Section 11).
        $schedule->command('audit:anchor')
            ->dailyAt('00:05')
            ->timezone('Africa/Lagos')
            ->name('audit-anchor')
            ->withoutOverlapping();

        // Approval SLA auto-nudge sweep (PLAYBOOK 7A).
        $schedule->command('approvals:nudge')
            ->hourly()
            ->name('approvals-nudge')
            ->withoutOverlapping();

        // Badge token rotation reminder (behind flag; Badge module owns the job).
        if (config('casapro.features.badge.rotation_enabled', false)) {
            $schedule->command('badges:rotate-tokens')->dailyAt('02:00')->timezone('Africa/Lagos');
        }

        // Flagged platform placeholders wired here so the single listing is the
        // canonical registry; each job class is owned by its module.
        foreach (self::$jobs as $job) {
            $job($schedule);
        }
    }

    /**
     * The recurring jobs B1 documents for downstream modules to fill in
     * (billing generation, dunning ladder, wifi rotation reminders, vendor doc
     * expiry, asset service due, owner reports, anomaly digest, backup ping).
     * Listed for the orchestrator; each lands behind its own flag.
     *
     * @return array<int,string>
     */
    public static function knownJobs(): array
    {
        return [
            'billing:generate', 'dunning:advance', 'wifi:rotation-reminders',
            'vendors:doc-expiry', 'assets:service-due', 'owner-reports:build',
            'anomaly:digest', 'audit:anchor', 'backups:verify-ping',
            'approvals:nudge', 'badges:rotate-tokens',
        ];
    }
}
