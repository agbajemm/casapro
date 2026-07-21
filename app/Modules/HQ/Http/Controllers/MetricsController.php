<?php

namespace App\Modules\HQ\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\HQ\Policies\HqMetricsPolicy;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HQ metrics rollups (core.md 2.1). All tenant-data reads use withoutEstateScope()
 * (legal only inside HQ). Policy: HqMetricsPolicy.
 */
class MetricsController extends ApiController
{
    public function __construct(private HqMetricsPolicy $policy) {}

    public function global(Request $request): JsonResponse
    {
        abort_unless($this->policy->view($request->user()), 403);

        return $this->data([
            'estates' => [
                'total' => Estate::count(),
                'active' => Estate::where('status', 'active')->count(),
                'onboarding' => Estate::where('status', 'onboarding')->count(),
            ],
            'units' => Unit::withoutEstateScope()->count(),
            'occupancies' => [
                'active' => UnitOccupancy::withoutEstateScope()->where('status', 'active')->count(),
                'closed' => UnitOccupancy::withoutEstateScope()->where('status', 'closed')->count(),
            ],
        ]);
    }

    public function forEstate(Request $request, Estate $estate): JsonResponse
    {
        abort_unless($this->policy->view($request->user()), 403);

        return $this->data([
            'estate_id' => $estate->id,
            'units' => Unit::withoutEstateScope()->where('estate_id', $estate->id)->count(),
            'occupancies' => [
                'active' => UnitOccupancy::withoutEstateScope()
                    ->where('estate_id', $estate->id)->where('status', 'active')->count(),
                'closed' => UnitOccupancy::withoutEstateScope()
                    ->where('estate_id', $estate->id)->where('status', 'closed')->count(),
            ],
        ]);
    }
}
