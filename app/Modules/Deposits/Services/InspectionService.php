<?php

namespace App\Modules\Deposits\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\UploadService;
use App\Modules\Deposits\Events\InspectionCompleted;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Deposits\Models\InspectionPhoto;
use Illuminate\Support\Carbon;

/**
 * Move-in / move-out inspections with room-by-room photo sets (deposits.md M11).
 * The manager itemizes deductions by hand from the timestamped photo sets.
 */
class InspectionService
{
    private const PHOTO_SCOPE = 'inspection';

    public function __construct(
        private UploadService $uploads,
        private AutomationDispatcher $dispatcher,
    ) {}

    /**
     * @param  array{room:string, upload_tokens:array, captured_at?:string}  $data
     * @return array<int,InspectionPhoto>
     */
    public function addPhotos(Inspection $inspection, array $data, User $actor): array
    {
        $capturedAt = isset($data['captured_at']) ? Carbon::parse($data['captured_at']) : now();
        $photos = [];

        foreach ($data['upload_tokens'] as $token) {
            $row = $this->uploads->consume($actor, $token, self::PHOTO_SCOPE);
            $photos[] = InspectionPhoto::create([
                'estate_id' => $inspection->estate_id,
                'inspection_id' => $inspection->id,
                'room' => $data['room'],
                'path' => $row->stored_path,
                'captured_at' => $capturedAt,
            ]);
        }

        return $photos;
    }

    public function complete(Inspection $inspection): Inspection
    {
        if ($inspection->status !== 'completed') {
            $inspection->forceFill(['status' => 'completed', 'completed_at' => now()])->save();

            $this->dispatcher->dispatch(new InspectionCompleted($inspection->estate_id, [
                'inspection_id' => $inspection->id, 'kind' => $inspection->kind,
            ]));
        }

        return $inspection;
    }
}
