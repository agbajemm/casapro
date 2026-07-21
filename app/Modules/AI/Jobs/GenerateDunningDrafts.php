<?php

namespace App\Modules\AI\Jobs;

use App\Modules\AI\Features\CollectionsAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Nightly Collections Agent batch (PLAYBOOK 7 feature 2). Queued through the BatchDispatcher. */
class GenerateDunningDrafts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $estateId) {}

    public function handle(CollectionsAgent $feature): void
    {
        $feature->runNightly($this->estateId);
    }
}
