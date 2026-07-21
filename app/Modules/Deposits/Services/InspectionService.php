<?php

namespace App\Modules\Deposits\Services;

use App\Models\User;
use App\Modules\AI\Jobs\RunInspectionComparison;
use App\Modules\AI\Services\AiGate;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\UploadService;
use App\Modules\Deposits\Events\InspectionCompleted;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Deposits\Models\InspectionPhoto;
use App\Modules\Deposits\Models\InspectionReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Move-in / move-out inspections with room-by-room photo sets (deposits.md M11).
 * The AI Inspection Comparator is a degradable seam: with no AI key the request
 * returns HTTP 200 status disabled and the manager itemizes by hand.
 */
class InspectionService
{
    private const PHOTO_SCOPE = 'inspection';

    public function __construct(
        private UploadService $uploads,
        private AutomationDispatcher $dispatcher,
        private AiGate $ai,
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

    /**
     * Request the AI comparison report (degradable). Returns the contract shapes:
     * 202-style queued (with report_id) when AI is enabled, or the disabled shape
     * (never an error) with a manual path when no key is configured.
     *
     * @return array{status:string, report_id?:int, message:string, manual_path?:string}
     */
    public function requestReport(Inspection $moveOut): array
    {
        if (! $this->ai->enabled()) {
            return [
                'status' => 'disabled',
                'message' => 'Connect CasaPro Intelligence to auto-compare inspections.',
                'manual_path' => 'Add deductions manually from the inspection photos.',
            ];
        }

        $moveIn = Inspection::where('estate_id', $moveOut->estate_id)
            ->where('kind', 'move_in')
            ->where(function ($q) use ($moveOut) {
                $q->where('booking_id', $moveOut->booking_id)->orWhere('occupancy_id', $moveOut->occupancy_id);
            })
            ->orderByDesc('id')
            ->first();

        return DB::transaction(function () use ($moveOut, $moveIn) {
            $report = InspectionReport::create([
                'estate_id' => $moveOut->estate_id,
                'inspection_id' => $moveOut->id,
                'move_in_inspection_id' => $moveIn?->id,
                'move_out_inspection_id' => $moveOut->id,
                'status' => 'queued',
                'label' => 'AI-assisted assessment, subject to manager confirmation',
                'findings' => [],
            ]);

            // Pair photos room-by-room and queue the comparator (binaries stay on
            // the private disk; only paths ride the queue).
            $moveInByRoom = $moveIn ? $moveIn->photos()->get()->groupBy('room') : collect();
            foreach ($moveOut->photos()->get()->groupBy('room') as $room => $outPhotos) {
                $inPhoto = $moveInByRoom->get($room)?->first();
                $outPhoto = $outPhotos->first();
                if ($inPhoto && $outPhoto) {
                    RunInspectionComparison::dispatch(
                        $moveOut->estate_id, $inPhoto->path, $outPhoto->path, (string) $room, $moveOut->id,
                    );
                }
            }

            return [
                'status' => 'queued',
                'report_id' => $report->id,
                'message' => 'AI-assisted assessment queued, subject to manager confirmation.',
            ];
        });
    }
}
