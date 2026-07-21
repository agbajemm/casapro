<?php

namespace App\Modules\Deliveries\Console;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Deliveries\Events\CustodyAging;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Services\DeliveryNotifier;
use Illuminate\Console\Command;

/**
 * Custody aging sweep + collection reminders (deliveries.md 4, C4). For every parcel
 * still in custody it re-reminds the resident (collection reminder), and once a
 * parcel ages past the threshold it fires custody.aging to nudge the manager and
 * resident. Registered on ScheduleRegistrar behind
 * casapro.features.deliveries.custody_sweep_enabled. Idempotent to re-run: it only
 * reads open custody rows and notifies.
 */
class CustodyAgingSweepCommand extends Command
{
    protected $signature = 'deliveries:custody-sweep {--hours=24 : aging threshold in hours}';

    protected $description = 'Re-remind residents of parcels in custody and nudge on aged custody.';

    public function handle(DeliveryNotifier $notifier, AutomationDispatcher $automation): int
    {
        $threshold = (int) $this->option('hours');
        $now = now();

        Delivery::withoutEstateScope()
            ->where('status', 'in_custody')
            ->whereNotNull('custody_at')
            ->chunkById(200, function ($deliveries) use ($notifier, $automation, $threshold, $now) {
                foreach ($deliveries as $delivery) {
                    // Collection reminder on every sweep.
                    $notifier->inCustody($delivery);

                    $agedHours = $delivery->custody_at->diffInHours($now);
                    if ($agedHours >= $threshold) {
                        $automation->dispatch(new CustodyAging($delivery->estate_id, [
                            'delivery_id' => $delivery->id,
                            'unit_id' => $delivery->unit_id,
                            'aged_hours' => $agedHours,
                        ]));
                    }
                }
            });

        return self::SUCCESS;
    }
}
