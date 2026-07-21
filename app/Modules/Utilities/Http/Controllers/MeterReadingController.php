<?php

namespace App\Modules\Utilities\Http\Controllers;

use App\Modules\Billing\Support\Access;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Utilities\Http\Requests\ImportCommitRequest;
use App\Modules\Utilities\Http\Requests\ImportPreviewRequest;
use App\Modules\Utilities\Http\Requests\StoreReadingRequest;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterReading;
use App\Modules\Utilities\Policies\MeterReadingPolicy;
use App\Modules\Utilities\Services\ReadingImportService;
use App\Modules\Utilities\Services\ReadingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeterReadingController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request, int $meterId): JsonResponse
    {
        $meter = Meter::find($meterId);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->policyAllows($request, MeterReadingPolicy::class, 'viewAny', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            MeterReading::where('meter_id', $meter->id)->orderByDesc('read_at')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (MeterReading $r) => $this->present($r),
        );
    }

    public function store(StoreReadingRequest $request, int $meterId, ReadingService $service): JsonResponse
    {
        $meter = Meter::find($meterId);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->policyAllows($request, MeterReadingPolicy::class, 'create', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        // A resident-submitted reading is flagged for review before it drives
        // billing or vending (SEC-P2-15). Management-entered readings are trusted.
        $source = Access::manages($request->user()) ? ($data['source'] ?? 'manual') : 'resident';

        try {
            $reading = $service->record(
                $meter,
                (float) $data['value'],
                Carbon::parse($data['read_at']),
                source: $source,
                recordedBy: $request->user()->id,
                allowRollover: (bool) ($data['allow_rollover'] ?? false),
            );
        } catch (\RuntimeException $e) {
            return $this->error('validation_failed', 'Reading rejected.', ['value' => $e->getMessage()], 422);
        }

        return $this->data($this->present($reading), status: 201);
    }

    public function importPreview(ImportPreviewRequest $request, ReadingImportService $service): JsonResponse
    {
        if (! $this->policyAllows($request, MeterReadingPolicy::class, 'import')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        try {
            $result = $service->preview(Access::estateId(), $request->validated()['upload_token']);
        } catch (\RuntimeException $e) {
            return $this->error('validation_failed', 'Import preview failed.', ['upload_token' => $e->getMessage()], 422);
        }

        return $this->data($result);
    }

    public function importCommit(ImportCommitRequest $request, ReadingImportService $service): JsonResponse
    {
        if (! $this->policyAllows($request, MeterReadingPolicy::class, 'import')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        try {
            $created = $service->commit(Access::estateId(), $request->validated()['batch_token']);
        } catch (\RuntimeException $e) {
            return $this->error('conflict', 'Import commit failed.', ['batch_token' => $e->getMessage()], 409);
        }

        return $this->data(['created' => $created], status: 201);
    }

    private function present(MeterReading $r): array
    {
        return [
            'id' => $r->id,
            'meter_id' => $r->meter_id,
            'value' => (float) $r->value,
            'consumption' => (float) $r->consumption,
            'read_at' => $r->read_at?->toIso8601String(),
            'source' => $r->source,
            'flagged_for_review' => (bool) $r->flagged_for_review,
        ];
    }
}
