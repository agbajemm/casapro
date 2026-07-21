<?php

namespace App\Modules\Wifi\Console;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Wifi\Events\WifiRotationDue;
use App\Modules\Wifi\Models\WifiNetwork;
use Illuminate\Console\Command;

/**
 * WiFi rotation reminders (wifi.md 5, PLAYBOOK 7A). Fires wifi.rotation_due for any
 * network whose rotation is due within its reminder lead, driving the facility task
 * plus the resident pre-notice stock automation. Behind
 * casapro.features.wifi.rotation_reminders_enabled (schedule name wifi:rotation-reminders
 * reserved in ScheduleRegistrar::knownJobs).
 */
class WifiRotationRemindersCommand extends Command
{
    protected $signature = 'wifi:rotation-reminders';

    protected $description = 'Fire wifi.rotation_due for networks with a rotation coming due';

    public function handle(AutomationDispatcher $automation): int
    {
        $count = 0;

        WifiNetwork::withoutEstateScope()
            ->whereNotNull('rotation_due_at')
            ->orderBy('id')
            ->chunkById(200, function ($networks) use ($automation, &$count) {
                foreach ($networks as $network) {
                    $lead = $network->rotation_reminder_lead_days ?? 7;
                    if ($network->rotation_due_at->copy()->subDays($lead)->isPast()) {
                        $automation->dispatch(new WifiRotationDue($network->estate_id, [
                            'network_id' => $network->id,
                            'due_at' => $network->rotation_due_at->toIso8601String(),
                        ]));
                        $count++;
                    }
                }
            });

        $this->info("Fired {$count} wifi.rotation_due event(s).");

        return self::SUCCESS;
    }
}
