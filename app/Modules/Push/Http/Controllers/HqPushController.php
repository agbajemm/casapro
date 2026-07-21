<?php

namespace App\Modules\Push\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Push\Http\Requests\PushDeliveryFilterRequest;
use App\Modules\Push\Models\PushDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * HQ deliverability panel data (push.md Section 2, checklist items 14, 20). Both
 * endpoints are hq_admin only (HqPushPolicy + EnsureHqAdmin on the route). The log
 * is cursor-paginated with estate/status/date filters; the summary aggregates sent,
 * a delivered estimate, pruned tokens, and a per-category breakdown for a window.
 */
class HqPushController extends ApiController
{
    /** GET /api/v1/hq/push/deliveries */
    public function deliveries(PushDeliveryFilterRequest $request): JsonResponse
    {
        Gate::authorize('hq-push.viewAny');

        $query = PushDelivery::query()->orderByDesc('id');

        if ($estate = $request->integer('estate')) {
            $query->where('estate_id', $estate);
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($from = $request->date('from')) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $query->where('created_at', '<=', $to);
        }

        $page = $query->cursorPaginate(min($request->integer('per_page', 25), 100));

        return $this->paginated($page, fn (PushDelivery $d) => [
            'id' => $d->id,
            'estate_id' => $d->estate_id,
            'user_id' => $d->user_id,
            'device_id' => $d->user_device_id,
            'category' => $d->category,
            'status' => $d->status,
            'collapse_key' => $d->collapse_key,
            'title' => $d->title,
            'route' => $d->route,
            'provider_error' => $d->provider_error,
            'created_at' => $d->created_at?->toIso8601String(),
        ]);
    }

    /** GET /api/v1/hq/push/summary */
    public function summary(Request $request): JsonResponse
    {
        Gate::authorize('hq-push.view');

        $from = $request->date('from') ?? now()->subWeek();
        $to = $request->date('to') ?? now();

        $base = PushDelivery::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<=', $to);

        if ($estate = $request->integer('estate')) {
            $base->where('estate_id', $estate);
        }

        $sent = (clone $base)->where('status', PushDelivery::STATUS_SENT)->count();
        $pruned = (clone $base)->where('status', PushDelivery::STATUS_PRUNED)->count();
        // Without provider delivery receipts, delivered is estimated as sent minus
        // failures (a conservative "delivered-ish", push.md GET /hq/push/summary).
        $failed = (clone $base)->where('status', PushDelivery::STATUS_FAILED)->count();

        $byCategory = (clone $base)
            ->where('status', PushDelivery::STATUS_SENT)
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return $this->data([
            'window' => $from->toDateString().'..'.$to->toDateString(),
            'sent' => $sent,
            'delivered_estimate' => max($sent - $failed, 0),
            'pruned_tokens' => $pruned,
            'by_category' => $byCategory,
        ]);
    }
}
