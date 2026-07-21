<?php

namespace App\Modules\Deliveries\Console;

use App\Modules\Deliveries\Models\Delivery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Courier PII retention purge (SECURITY.md 17.4, checklist 13). 180 days after a
 * delivery reaches collected (or is otherwise closed), courier_phone and the
 * waybill/tracking data (Parcel Snap extraction) are purged and the proof/parcel
 * image deleted from the private disk. The non-reversible delivery record and its
 * immutable delivery_events trail are RETAINED for dispute resolution. Registered on
 * ScheduleRegistrar behind casapro.features.deliveries.pii_purge_enabled.
 */
class PurgeDeliveryPiiCommand extends Command
{
    protected $signature = 'deliveries:purge-pii {--days=180 : retention window in days}';

    protected $description = 'Purge courier phone and waybill/Parcel Snap PII past the retention window.';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) $this->option('days'));
        $purged = 0;

        Delivery::withoutEstateScope()
            ->whereNotNull('collected_at')
            ->where('collected_at', '<=', $cutoff)
            ->whereNull('pii_purged_at')
            ->chunkById(200, function ($deliveries) use (&$purged) {
                foreach ($deliveries as $delivery) {
                    if ($delivery->proof_photo_path) {
                        Storage::disk('local')->delete($delivery->proof_photo_path);
                    }

                    $delivery->forceFill([
                        'courier_phone' => null,
                        'parcel_snap' => null,
                        'proof_photo_path' => null,
                        'pii_purged_at' => now(),
                    ])->save();

                    $purged++;
                }
            });

        $this->info("Purged PII on {$purged} deliveries.");

        return self::SUCCESS;
    }
}
