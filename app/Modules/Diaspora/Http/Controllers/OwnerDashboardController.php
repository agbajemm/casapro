<?php

namespace App\Modules\Diaspora\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Diaspora\Models\OwnerSnapshot;
use App\Modules\Diaspora\Seams\UnitTickets;
use App\Modules\Diaspora\Services\OwnerDashboardService;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Support\Access;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only diaspora owner surface (diaspora.md M12). Every read is object-level
 * scoped to units the caller holds an active owner occupancy on (IDOR primary
 * risk); no write path into other modules.
 */
class OwnerDashboardController extends ApiController
{
    use HandlesModuleAuth;

    public function units(Request $request, OwnerDashboardService $service): JsonResponse
    {
        if (! Access::memberOf($request->user())) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $unitIds = $this->ownedUnitIds($request);
        $units = Unit::whereIn('id', $unitIds)->get();

        return $this->data($units->map(function (Unit $unit) {
            $report = OwnerReport::where('unit_id', $unit->id)->orderByDesc('period')->first();
            $occupied = UnitOccupancy::where('unit_id', $unit->id)->where('status', 'active')
                ->whereIn('role', ['tenant', 'shortlet_guest', 'owner'])->exists();

            return [
                'id' => $unit->id,
                'label' => $unit->label,
                'occupancy_status' => $occupied ? 'occupied' : 'vacant',
                'latest_report' => $report ? ['id' => $report->id, 'period' => $report->period, 'verdict' => $report->verdict_state] : null,
            ];
        })->all());
    }

    public function dashboard(Request $request, int $unit, OwnerDashboardService $service): JsonResponse
    {
        $model = Unit::find($unit);
        if (! $model) {
            return $this->error('not_found', 'Unit not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Diaspora\Policies\OwnerDashboardPolicy::class, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($service->dashboard($model));
    }

    public function tickets(Request $request, int $unit, UnitTickets $tickets): JsonResponse
    {
        $model = Unit::find($unit);
        if (! $model) {
            return $this->error('not_found', 'Unit not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Diaspora\Policies\OwnerDashboardPolicy::class, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($tickets->openForUnit($model->estate_id, $model->id));
    }

    public function inspections(Request $request, int $unit): JsonResponse
    {
        $model = Unit::find($unit);
        if (! $model) {
            return $this->error('not_found', 'Unit not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Diaspora\Policies\OwnerDashboardPolicy::class, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $rows = Inspection::where('unit_id', $model->id)->orderByDesc('id')->get();

        return $this->data($rows->map(fn (Inspection $i) => [
            'id' => $i->id, 'kind' => $i->kind, 'status' => $i->status,
            'completed_at' => $i->completed_at?->toIso8601String(),
            'report_id' => optional($i->report()->first())->id,
        ])->all());
    }

    public function snapshots(Request $request, int $unit): JsonResponse
    {
        $model = Unit::find($unit);
        if (! $model) {
            return $this->error('not_found', 'Unit not found.', [], 404);
        }
        if (! $this->policyAllows($request, \App\Modules\Diaspora\Policies\OwnerSnapshotPolicy::class, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $rows = OwnerSnapshot::where('unit_id', $model->id)->orderByDesc('captured_at')->get();

        return $this->data($rows->map(fn (OwnerSnapshot $s) => [
            'id' => $s->id,
            'slot' => $s->slot,
            'captured_at' => $s->captured_at?->toIso8601String(),
            'url' => $this->signedMediaUrl($s->path),
            'source' => $s->source,
        ])->all(), ['note' => 'Upload-based snapshots; RTSP live feed is a later phase.']);
    }

    private function ownedUnitIds(Request $request): array
    {
        return UnitOccupancy::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('role', Access::OWNER_ROLES)
            ->where('status', 'active')
            ->pluck('unit_id')->unique()->all();
    }

    /** Short-TTL signed URL for private media (SECURITY.md 10). */
    private function signedMediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // Prefer a signed media route when the platform exposes one; otherwise a
        // short-TTL signed disk URL. Never a stable public URL.
        if (\Illuminate\Support\Facades\Route::has('media.download')) {
            return \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'media.download', now()->addMinutes(5), ['path' => $path], absolute: false,
            );
        }

        try {
            return \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl($path, now()->addMinutes(5));
        } catch (\Throwable) {
            // Local driver has no native signed URL in dev; the media serving
            // route is wired at integration (docs/qa/REQUESTS.md).
            return null;
        }
    }
}
