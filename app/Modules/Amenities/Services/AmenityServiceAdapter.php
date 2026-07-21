<?php

namespace App\Modules\Amenities\Services;

use App\Models\User;
use App\Modules\AI\Contracts\AmenityService;
use App\Modules\Amenities\Models\Amenity;
use Illuminate\Support\Carbon;

/**
 * Real implementation of B6's AmenityService seam (amenities.md). availability() reads
 * open slots for the concierge; bookForCaller() books ONLY as the calling resident
 * (scoped), never on behalf of another user. Overrides B6's AmenityServiceStub.
 */
class AmenityServiceAdapter implements AmenityService
{
    public function __construct(
        private AvailabilityService $availability,
        private ReservationService $reservations,
    ) {}

    /**
     * @param  array{amenity?:string, date?:string}  $params
     * @return array<int, array{amenity:string, date:string, slots:array<int,string>}>
     */
    public function availability(User $caller, int $estateId, array $params): array
    {
        $query = Amenity::query()->where('estate_id', $estateId)->where('status', 'active');

        if (! empty($params['amenity'])) {
            $query->where('name', $params['amenity']);
        }

        $date = ! empty($params['date']) ? Carbon::parse($params['date'])->startOfDay() : now()->startOfDay();

        $out = [];
        foreach ($query->with('rule')->get() as $amenity) {
            $calendar = $this->availability->forAmenity($amenity, $date->toIso8601String(), $date->copy()->addDay()->toIso8601String());

            $openSlots = [];
            foreach ($calendar['slots'] as $slot) {
                if ($slot['state'] === 'open') {
                    $openSlots[] = $slot['starts_at'];
                }
            }

            $out[] = [
                'amenity' => (string) $amenity->name,
                'date' => $date->toDateString(),
                'slots' => $openSlots,
            ];
        }

        return $out;
    }

    /**
     * @param  array{amenity:string, date:string, slot:string}  $params
     * @return array{id:int, amenity:string, date:string, slot:string, status:string, deep_link:string}
     */
    public function bookForCaller(User $caller, int $estateId, array $params): array
    {
        $amenity = Amenity::query()
            ->where('estate_id', $estateId)
            ->where('name', $params['amenity'] ?? '')
            ->with('rule')
            ->first();

        if (! $amenity) {
            return [
                'id' => 0,
                'amenity' => $params['amenity'] ?? 'amenity',
                'date' => $params['date'] ?? '',
                'slot' => $params['slot'] ?? '',
                'status' => 'not_found',
                'deep_link' => '/amenities',
            ];
        }

        $result = $this->reservations->book($caller, $amenity, null, [
            'starts_at' => $params['slot'],
            'party_size' => 1,
        ]);

        $reservation = $result['reservation'];

        return [
            'id' => (int) $reservation->id,
            'amenity' => (string) $amenity->name,
            'date' => $params['date'] ?? Carbon::parse($params['slot'])->toDateString(),
            'slot' => $params['slot'] ?? '',
            'status' => (string) $reservation->status,
            'deep_link' => '/amenities/reservations/'.$reservation->id,
        ];
    }
}
