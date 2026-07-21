<?php

namespace App\Modules\AI\Jobs;

use App\Modules\AI\Features\AnomalySentinel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Daily Anomaly Sentinel brief (PLAYBOOK 7 feature 7). Queued; routes non-interactive work through the BatchDispatcher. */
class RunAnomalySentinel implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $estateId) {}

    public function handle(AnomalySentinel $feature): void
    {
        $feature->brief($this->estateId);
    }
}
