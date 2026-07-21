<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deliveries\Policies\LockerPolicy;
use App\Modules\Deliveries\Seams\LockerDriver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SCAFFOLD smart-locker endpoints (deliveries.md 2.4). Every call returns the driver
 * result: with no hardware configured that is the designed data.status:
 * "locker_disabled" (HTTP 200). Plugs in a real LockerDriver without a rebuild; a
 * live badge-gated release inherits the M3 badge control.
 */
class LockerController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request, LockerDriver $driver): JsonResponse
    {
        if (! $this->policyAllows($request, LockerPolicy::class, 'viewAny')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($driver->banks(Access::estateId()));
    }

    public function assign(Request $request, int $delivery, LockerDriver $driver): JsonResponse
    {
        if (! $this->policyAllows($request, LockerPolicy::class, 'assign')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($driver->assign(Access::estateId(), $delivery));
    }

    public function release(Request $request, int $locker, LockerDriver $driver): JsonResponse
    {
        if (! $this->policyAllows($request, LockerPolicy::class, 'release')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($driver->release(Access::estateId(), $locker));
    }
}
