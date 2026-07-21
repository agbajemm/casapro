<?php

namespace App\Modules\Utilities\Http\Controllers;

use App\Modules\Billing\Support\Access;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Services\ConsumptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Consumption dashboards (utilities.md, ConsumptionPolicy). Management reads
 * estate-wide; residents only their own meters (object-level, checklist item 11).
 * The AI forecast field is never fabricated here; it is added only by the
 * degradable seam when AI is enabled.
 */
class ConsumptionController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request, ConsumptionService $service): JsonResponse
    {
        $meter = $this->resolveMeter($request);

        if (! $meter) {
            return $this->error('not_found', 'No meter matched the filters.', [], 404);
        }

        // ConsumptionPolicy@view: management estate-wide, resident own meter only.
        if (! Access::manages($request->user()) && ! Access::occupiesUnit($request->user(), $meter->unit_id)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($service->series($meter, $request->query('from'), $request->query('to'), (string) $request->query('granularity', 'day')));
    }

    public function own(Request $request, ConsumptionService $service): JsonResponse
    {
        // ConsumptionPolicy@viewOwn.
        if (Access::roleIn($request->user()) === null) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $meter = $this->resolveMeter($request);

        if (! $meter || ! Access::occupiesUnit($request->user(), $meter->unit_id)) {
            return $this->error('not_found', 'No meter matched the filters.', [], 404);
        }

        return $this->data($service->series($meter, $request->query('from'), $request->query('to'), (string) $request->query('granularity', 'day')));
    }

    private function resolveMeter(Request $request): ?Meter
    {
        $query = Meter::query();

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        return $query->orderByDesc('id')->first();
    }
}
