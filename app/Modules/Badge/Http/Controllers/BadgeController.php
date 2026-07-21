<?php

namespace App\Modules\Badge\Http\Controllers;

use App\Modules\Badge\Models\Badge;
use App\Modules\Badge\Policies\BadgePolicy;
use App\Modules\Badge\Services\BadgeService;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Authenticated badge surfaces (badge.md 2.1). NO-TENANT: the badge belongs to the
 * user via their occupancy, so no X-Estate-Id is required. Object-level ownership
 * (own occupancies only) is enforced via BadgePolicy. Badges are lazily issued for
 * an active occupancy that does not yet have one.
 */
class BadgeController extends ApiController
{
    public function show(Request $request, BadgeService $service): JsonResponse
    {
        $badge = $this->defaultBadge($request, $service);
        if (! $badge) {
            return $this->error('not_found', 'No active badge.', [], 404);
        }
        if (! app(BadgePolicy::class)->viewOwn($request->user(), $badge)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($service->present($badge), meta: ['server_time' => now()->toIso8601String()]);
    }

    public function index(Request $request, BadgeService $service): JsonResponse
    {
        $occupancies = UnitOccupancy::withoutEstateScope()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->get();

        $badges = $occupancies->map(fn (UnitOccupancy $o) => $service->present($service->issueForOccupancy($o)));

        return $this->data($badges->values());
    }

    public function forOccupancy(Request $request, int $occupancy, BadgeService $service): JsonResponse
    {
        $model = UnitOccupancy::withoutEstateScope()
            ->where('id', $occupancy)
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        if (! $model) {
            return $this->error('not_found', 'Occupancy not found.', [], 404);
        }

        $badge = $service->issueForOccupancy($model);

        if (! app(BadgePolicy::class)->viewOwn($request->user(), $badge)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($service->present($badge));
    }

    public function rotate(Request $request, BadgeService $service): JsonResponse
    {
        $badge = $this->defaultBadge($request, $service);
        if (! $badge) {
            return $this->error('not_found', 'No active badge.', [], 404);
        }
        if (! app(BadgePolicy::class)->rotate($request->user(), $badge)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $service->rotate($badge);
        $badge->refresh();
        $presented = $service->present($badge);

        return $this->data([
            'badge_id' => $presented['badge_id'],
            'token' => $presented['token'],
            'token_rotates_at' => $presented['token_rotates_at'],
        ]);
    }

    private function defaultBadge(Request $request, BadgeService $service): ?Badge
    {
        $occupancy = UnitOccupancy::withoutEstateScope()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->orderBy('id')
            ->first();

        return $occupancy ? $service->issueForOccupancy($occupancy) : null;
    }
}
