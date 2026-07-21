<?php

namespace App\Modules\Diaspora\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Diaspora\Services\OwnerReportPresenter;
use App\Modules\Shortlet\Support\Access;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Monthly Owner Reports: verdict-first detail + rate-stamped USD toggle (diaspora.md). */
class OwnerReportController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request, OwnerReportPresenter $presenter): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', OwnerReport::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = OwnerReport::query()->orderByDesc('period')
            ->when($request->query('unit'), fn ($q, $v) => $q->where('unit_id', $v));

        // Non-managers see reports for their owned units only.
        if (! Access::manages($request->user())) {
            $query->where(function ($q) use ($request) {
                $q->where('owner_user_id', $request->user()->id)
                    ->orWhereIn('unit_id', $this->ownedUnitIds($request));
            });
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (OwnerReport $r) => $presenter->summary($r),
        );
    }

    public function show(Request $request, int $id, OwnerReportPresenter $presenter): JsonResponse
    {
        $report = OwnerReport::find($id);
        if (! $report) {
            return $this->error('not_found', 'Report not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $report)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $currency = strtolower((string) $request->query('currency', 'ngn'));

        return $this->data($presenter->detail($report, $currency));
    }

    private function ownedUnitIds(Request $request): array
    {
        return \App\Modules\Identity\Models\UnitOccupancy::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('role', Access::OWNER_ROLES)
            ->where('status', 'active')
            ->pluck('unit_id')->all();
    }
}
