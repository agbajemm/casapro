<?php

namespace App\Modules\Community\Services;

use App\Modules\Billing\Contracts\ArrearsProvider;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Collection;

/**
 * Resolves a broadcast segment ({building_ids, roles, arrears}) into the recipient
 * set entirely server-side (community.md Section 3, checklist item 9). Callers only
 * ever receive a count plus a small sample; the full list never crosses the wire.
 * Arrears filtering rides the B2 ArrearsProvider seam.
 */
class SegmentResolver
{
    private const COMMUNITY_CATEGORY = 'community';

    public function __construct(private ArrearsProvider $arrears) {}

    /**
     * Preview payload for POST /broadcasts/segment-preview.
     *
     * @param  array<string,mixed>  $segment
     * @return array{recipient_count:int, sample:array<int,array{unit:?string,name:string}>, channels:array{in_app:int,email:int}}
     */
    public function preview(int $estateId, array $segment): array
    {
        $recipients = $this->recipients($estateId, $segment);

        $emailEligible = $this->emailEligible($recipients);

        return [
            'recipient_count' => $recipients->count(),
            // A small sample only (<= 5): the client cannot enumerate the full list.
            'sample' => $recipients->take(5)->map(fn (array $r) => [
                'unit' => $r['unit'],
                'name' => $r['name'],
            ])->values()->all(),
            'channels' => [
                'in_app' => $recipients->count(),
                'email' => $emailEligible->count(),
            ],
        ];
    }

    /**
     * The full resolved recipient set. Consumed server-side by the fan-out only.
     *
     * @param  array<string,mixed>  $segment
     * @return Collection<int, array{user_id:int, name:string, email:?string, unit:?string, unit_id:?int}>
     */
    public function recipients(int $estateId, array $segment): Collection
    {
        $estate = Estate::find($estateId);

        if (! $estate) {
            return collect();
        }

        $members = $estate->members()->wherePivot('status', 'active')->get();

        // Per-user active occupancy facts (unit, building, occupancy roles).
        $occupancy = $this->occupancyIndex($estateId);

        $buildingIds = array_map('intval', (array) ($segment['building_ids'] ?? []));
        $roles = array_map('strval', (array) ($segment['roles'] ?? []));
        $arrearsFilter = $segment['arrears'] ?? null;

        $arrearsUserIds = $arrearsFilter
            ? collect($this->arrears->openArrears($estateId))->pluck('user_id')->map('intval')->all()
            : [];

        return $members->filter(function ($member) use ($occupancy, $buildingIds, $roles, $arrearsUserIds, $arrearsFilter) {
            $facts = $occupancy->get($member->id);

            if ($buildingIds && ! ($facts && in_array((int) $facts['building_id'], $buildingIds, true))) {
                return false;
            }

            if ($roles) {
                $pivotRole = $member->pivot->role;
                $occRoles = $facts['roles'] ?? [];
                if (! in_array($pivotRole, $roles, true) && ! array_intersect($occRoles, $roles)) {
                    return false;
                }
            }

            if ($arrearsFilter && ! in_array((int) $member->id, $arrearsUserIds, true)) {
                return false;
            }

            return true;
        })->map(function ($member) use ($occupancy) {
            $facts = $occupancy->get($member->id);

            return [
                'user_id' => (int) $member->id,
                'name' => (string) $member->name,
                'email' => $member->email,
                'unit' => $facts['unit_label'] ?? null,
                'unit_id' => $facts['unit_id'] ?? null,
            ];
        })->values();
    }

    /**
     * @return Collection<int, array{unit_id:int, unit_label:?string, building_id:?int, roles:array<int,string>}>
     */
    private function occupancyIndex(int $estateId): Collection
    {
        return UnitOccupancy::withoutEstateScope()
            ->with('unit')
            ->where('estate_id', $estateId)
            ->where('status', 'active')
            ->get()
            ->groupBy('user_id')
            ->map(function ($rows) {
                $first = $rows->first();

                return [
                    'unit_id' => (int) $first->unit_id,
                    'unit_label' => $first->unit?->label,
                    'building_id' => $first->unit?->building_id,
                    'roles' => $rows->pluck('role')->filter()->unique()->values()->all(),
                ];
            });
    }

    /**
     * @param  Collection<int, array{user_id:int}>  $recipients
     * @return Collection<int, array{user_id:int}>
     */
    private function emailEligible(Collection $recipients): Collection
    {
        $userIds = $recipients->pluck('user_id')->all();

        $prefs = NotificationPreference::whereIn('user_id', $userIds)
            ->whereNull('estate_id')
            ->get()
            ->keyBy('user_id');

        $default = NotificationPreference::defaults()['categories'][self::COMMUNITY_CATEGORY]['email'] ?? true;

        return $recipients->filter(function (array $r) use ($prefs, $default) {
            $pref = $prefs->get($r['user_id']);
            $categories = $pref?->categories ?? null;

            return (bool) ($categories[self::COMMUNITY_CATEGORY]['email'] ?? $default);
        });
    }
}
