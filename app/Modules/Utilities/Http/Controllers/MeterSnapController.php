<?php

namespace App\Modules\Utilities\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\UploadToken;
use App\Modules\Utilities\Contracts\MeterVisionService;
use App\Modules\Utilities\Http\Requests\SnapRequest;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterSnap;
use App\Modules\Utilities\Policies\MeterSnapPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Meter Snap (utilities.md). A thin degradable seam: B2 owns the row and the
 * review-queue write; B6 owns the vision model call. When AI is off the endpoint
 * returns HTTP 200 status ai_disabled (never an error) with the manual fallback
 * pointer (checklist item 15).
 */
class MeterSnapController extends ApiController
{
    use HandlesModuleAuth;

    public function store(SnapRequest $request, int $meterId, MeterVisionService $vision): JsonResponse
    {
        $meter = Meter::find($meterId);

        if (! $meter) {
            return $this->error('not_found', 'Meter not found.', [], 404);
        }

        if (! $this->policyAllows($request, MeterSnapPolicy::class, 'create', $meter)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Degraded state: designed disabled response, manual fallback present.
        if (! $vision->isEnabled()) {
            return $this->data([
                'status' => 'ai_disabled',
                'message' => 'Meter Snap needs CasaPro Intelligence. Enter the reading manually for now.',
                'fallback' => 'POST /meters/'.$meter->id.'/readings',
            ]);
        }

        $token = UploadToken::where('token', $request->validated()['upload_token'])->first();

        if (! $token || ! $token->isUsable('meter_snap')) {
            return $this->error('validation_failed', 'Invalid or expired upload token.', ['upload_token' => 'invalid'], 422);
        }

        $token->forceFill(['consumed_at' => now()])->save();

        $snap = MeterSnap::create([
            'meter_id' => $meter->id,
            'image_path' => $token->stored_path,
            'status' => 'queued',
            'submitted_by' => $request->user()->id,
        ]);

        $vision->queueSnap($meter->estate_id, $meter->id, (string) $token->stored_path);

        return $this->data([
            'snap_id' => $snap->id,
            'status' => 'queued',
            'ai_enabled' => true,
        ], status: 202);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $snap = MeterSnap::with('meter')->find($id);

        if (! $snap) {
            return $this->error('not_found', 'Snap not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $snap)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data([
            'snap_id' => $snap->id,
            'meter_id' => $snap->meter_id,
            'status' => $snap->status,
            'extracted_value' => $snap->extracted_value !== null ? (float) $snap->extracted_value : null,
            'confidence' => $snap->confidence !== null ? (float) $snap->confidence : null,
        ]);
    }
}
