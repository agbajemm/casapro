<?php

namespace App\Modules\Amenities\Services;

use App\Modules\Amenities\Models\Amenity;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Support\QuietHours;
use Illuminate\Support\Carbon;

/**
 * Builds the availability calendar for an amenity (amenities.md Section 3). Each slot
 * is sized by the rule slot length; state is open | full | quiet_hours | closed.
 * Quiet-hours slots are returned but never bookable. Availability is always recomputed
 * server-side so the client can never race a stale cached view (checklist item 7).
 */
class AvailabilityService
{
    /** Guardrail so a wide ?from&to range cannot spin an unbounded slot loop. */
    private const MAX_SLOTS = 336; // 14 days of hourly slots

    /**
     * @return array{amenity_id:int, slot_length_minutes:int, quiet_hours:array{from:?string,to:?string}, slots:array<int,array<string,mixed>>}
     */
    public function forAmenity(Amenity $amenity, ?string $from, ?string $to): array
    {
        $rule = $amenity->rule;
        $slotLength = (int) ($rule->slot_length_minutes ?? 60);
        $capacity = (int) ($rule->capacity ?? 1);

        $start = $from ? Carbon::parse($from) : now()->startOfDay();
        $end = $to ? Carbon::parse($to) : $start->copy()->addDay();

        if ($end->lte($start)) {
            $end = $start->copy()->addDay();
        }

        // Preload reservations overlapping the window in one query.
        $reservations = Reservation::query()
            ->where('estate_id', $amenity->estate_id)
            ->where('amenity_id', $amenity->id)
            ->whereIn('status', Reservation::ACTIVE)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->get(['starts_at', 'ends_at', 'party_size']);

        $slots = [];
        $cursor = $start->copy();
        $count = 0;

        while ($cursor->lt($end) && $count < self::MAX_SLOTS) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes($slotLength);

            $booked = 0;
            foreach ($reservations as $r) {
                if ($r->starts_at && $r->ends_at && $r->starts_at->lt($slotEnd) && $r->ends_at->gt($slotStart)) {
                    $booked += (int) $r->party_size;
                }
            }

            $slots[] = [
                'starts_at' => $slotStart->toIso8601String(),
                'ends_at' => $slotEnd->toIso8601String(),
                'capacity' => $capacity,
                'booked' => $booked,
                'state' => $this->stateFor($amenity, $rule, $slotStart, $booked, $capacity),
            ];

            $cursor->addMinutes($slotLength);
            $count++;
        }

        return [
            'amenity_id' => (int) $amenity->id,
            'slot_length_minutes' => $slotLength,
            'quiet_hours' => [
                'from' => $rule->quiet_from ?? null,
                'to' => $rule->quiet_to ?? null,
            ],
            'slots' => $slots,
        ];
    }

    private function stateFor(Amenity $amenity, $rule, Carbon $slotStart, int $booked, int $capacity): string
    {
        if ($amenity->status !== 'active') {
            return 'closed';
        }

        if ($rule && ! QuietHours::withinOperating($rule->open_from, $rule->open_to, $slotStart)) {
            return 'closed';
        }

        if ($rule && QuietHours::covers($rule->quiet_from, $rule->quiet_to, $slotStart)) {
            return 'quiet_hours';
        }

        if ($booked >= $capacity) {
            return 'full';
        }

        return 'open';
    }
}
