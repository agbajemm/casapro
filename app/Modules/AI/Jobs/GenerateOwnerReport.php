<?php

namespace App\Modules\AI\Jobs;

use App\Modules\AI\Features\OwnerReportWriter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Monthly diaspora Owner Report (PLAYBOOK 7 feature 9). Queued, batch, deep tier. */
class GenerateOwnerReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $estateId,
        public int $ownerUserId,
        public string $period,
        public array $figures,
        public ?float $usdRateKoboPerUsd = null,
    ) {}

    public function handle(OwnerReportWriter $writer): void
    {
        $writer->write($this->estateId, $this->ownerUserId, $this->period, $this->figures, $this->usdRateKoboPerUsd);
    }
}
