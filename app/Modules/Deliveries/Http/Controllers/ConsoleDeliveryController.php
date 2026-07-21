<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Policies\ConsoleDeliveryPolicy;
use App\Modules\Deliveries\Services\DeliveryAnalyticsService;
use App\Modules\Deliveries\Support\DeliveryPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manager delivery console (deliveries.md 2.3). Estate admin/manager: the live +
 * historical board with filters and volume analytics. Labels and state only, never
 * courier_phone on the board.
 */
class ConsoleDeliveryController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, ConsoleDeliveryPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Delivery::query()->with('unit')->orderByDesc('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($unitId = $request->query('unit_id')) {
            $query->where('unit_id', (int) $unitId);
        }
        if ($vendor = $request->query('vendor')) {
            $query->where('vendor', $vendor);
        }
        if ($from = $request->query('from')) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->where('created_at', '<=', $to);
        }
        if ($request->query('aging')) {
            $query->where('status', 'in_custody')->whereNotNull('custody_at');
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Delivery $d) => DeliveryPresenter::consoleRow($d),
        );
    }

    public function analytics(Request $request, DeliveryAnalyticsService $analytics): JsonResponse
    {
        if (! $this->policyAllows($request, ConsoleDeliveryPolicy::class, 'analytics')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($analytics->analytics(
            Access::estateId(),
            $request->query('from'),
            $request->query('to'),
        ));
    }
}
