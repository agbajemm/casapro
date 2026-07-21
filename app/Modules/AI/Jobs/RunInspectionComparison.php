<?php

namespace App\Modules\AI\Jobs;

use App\Modules\AI\Vision\InspectionComparator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * Inspection Comparator run (PLAYBOOK 7 feature 6, 7A.4). Queued: the paired room
 * images are read from the private disk by path so binaries never sit on the queue.
 */
class RunInspectionComparison implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $estateId,
        public string $moveInPath,
        public string $moveOutPath,
        public string $room,
        public ?int $inspectionId = null,
    ) {}

    public function handle(InspectionComparator $comparator): void
    {
        $disk = Storage::disk('local');

        if (! $disk->exists($this->moveInPath) || ! $disk->exists($this->moveOutPath)) {
            return;
        }

        $comparator->compareRoom(
            $this->estateId,
            $disk->get($this->moveInPath),
            $disk->get($this->moveOutPath),
            $this->room,
            $this->inspectionId,
        );
    }
}
