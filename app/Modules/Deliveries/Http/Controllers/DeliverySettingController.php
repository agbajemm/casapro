<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deliveries\Http\Requests\UpdateDeliverySettingsRequest;
use App\Modules\Deliveries\Models\DeliverySetting;
use App\Modules\Deliveries\Policies\DeliverySettingPolicy;
use App\Modules\Deliveries\Services\DeliverySettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Estate delivery settings (deliveries.md 2.3, 3.7). Estate admin/manager. The
 * auto_release_to_staff surface is a per-resident standing policy; the manager toggle
 * only enables the capability estate-wide (never a guard default). Changes audited.
 */
class DeliverySettingController extends ApiController
{
    use HandlesModuleAuth;

    public function show(Request $request, DeliverySettingService $service): JsonResponse
    {
        if (! $this->policyAllows($request, DeliverySettingPolicy::class, 'view')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->present($service->resolve(Access::estateId())));
    }

    public function update(UpdateDeliverySettingsRequest $request, DeliverySettingService $service): JsonResponse
    {
        if (! $this->policyAllows($request, DeliverySettingPolicy::class, 'update')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $setting = $service->update($request->user(), Access::estateId(), $request->validated());

        return $this->data($this->present($setting));
    }

    private function present(DeliverySetting $s): array
    {
        return [
            'custody_enabled' => (bool) $s->custody_enabled,
            'food_priority_window_minutes' => (int) $s->food_priority_window_minutes,
            'auto_release_to_staff' => $s->auto_release_to_staff ?? ['enabled' => false, 'occupancy_ids' => []],
            'locker_mode' => $s->locker_mode,
        ];
    }
}
