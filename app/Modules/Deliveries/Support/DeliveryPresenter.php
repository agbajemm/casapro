<?php

namespace App\Modules\Deliveries\Support;

use App\Modules\Deliveries\Models\Delivery;
use Illuminate\Support\Facades\URL;

/**
 * Response shaping for deliveries (deliveries.md 3). Three audiences, three shapes:
 *  - residentDetail: the raiser's own delivery, may carry courier_phone (their PII)
 *    and the immutable events trail;
 *  - gateRow / gateDetail: the guard board and card, unit LABEL + state only, never
 *    courier_phone or resident PII (SECURITY.md 17.5, checklist 12);
 *  - consoleRow: the manager board.
 * The proof photo is served through a short-TTL signed URL, never a raw path.
 */
class DeliveryPresenter
{
    /** Resident-facing single delivery with its events trail. */
    public static function residentDetail(Delivery $d): array
    {
        return array_merge(self::core($d), [
            'courier_phone' => $d->courier_phone, // the raiser's own PII
            'courier_name' => $d->courier_name,
            'drop_preference' => $d->drop_preference,
            'resolution' => $d->resolution,
            'proof_photo_url' => self::proofUrl($d),
            'received_by' => self::receivedBy($d),
            'events' => $d->events->map(fn ($e) => [
                'type' => $e->type,
                'at' => $e->created_at?->toIso8601String(),
                'meta' => $e->meta,
            ])->values(),
        ]);
    }

    /** Resident list row. */
    public static function residentRow(Delivery $d): array
    {
        return self::core($d);
    }

    /** Guard board row: labels + state only, no courier_phone, no resident PII. */
    public static function gateRow(Delivery $d): array
    {
        return [
            'id' => $d->id,
            'status' => $d->status,
            'kind' => $d->kind,
            'vendor' => $d->vendor,
            'courier_name' => $d->courier_name,
            'unit' => self::unit($d),
            'perishable' => (bool) $d->perishable,
            'custody_location' => $d->custody_location,
            'drop_preference' => $d->drop_preference,
            'resolution' => $d->resolution,
            'arrived_at' => $d->arrived_at?->toIso8601String(),
        ];
    }

    /** Guard walk-up log response (deliveries.md 3.3). */
    public static function gateWalkUp(Delivery $d, ?array $loggedBy): array
    {
        return [
            'id' => $d->id,
            'status' => $d->status,
            'kind' => $d->kind,
            'vendor' => $d->vendor,
            'unit' => self::unit($d),
            'logged_by' => $loggedBy,
            'parcel_snap' => $d->parcel_snap,
            'arrived_at' => $d->arrived_at?->toIso8601String(),
        ];
    }

    /** Manager board row (includes drop resolution + custody, still label only). */
    public static function consoleRow(Delivery $d): array
    {
        return array_merge(self::gateRow($d), [
            'collected_at' => $d->collected_at?->toIso8601String(),
            'custody_at' => $d->custody_at?->toIso8601String(),
            'created_at' => $d->created_at?->toIso8601String(),
        ]);
    }

    /** Handover completion response (deliveries.md 3.4). */
    public static function handover(Delivery $d): array
    {
        return [
            'id' => $d->id,
            'status' => $d->status,
            'received_by' => self::receivedBy($d),
            'proof_photo_url' => self::proofUrl($d),
            'collected_at' => $d->collected_at?->toIso8601String(),
        ];
    }

    private static function core(Delivery $d): array
    {
        return [
            'id' => $d->id,
            'status' => $d->status,
            'kind' => $d->kind,
            'vendor' => $d->vendor,
            'description' => $d->description,
            'perishable' => (bool) $d->perishable,
            'unit' => self::unit($d),
            'custody_location' => $d->custody_location,
            'expected_window' => [
                'from' => $d->expected_from?->toIso8601String(),
                'to' => $d->expected_to?->toIso8601String(),
            ],
            'arrived_at' => $d->arrived_at?->toIso8601String(),
            'collected_at' => $d->collected_at?->toIso8601String(),
            'created_at' => $d->created_at?->toIso8601String(),
        ];
    }

    private static function unit(Delivery $d): ?array
    {
        return $d->unit ? ['id' => $d->unit->id, 'label' => $d->unit->label] : null;
    }

    private static function receivedBy(Delivery $d): ?array
    {
        if (! $d->received_occupancy_id) {
            return null;
        }

        return [
            'occupancy_id' => $d->received_occupancy_id,
            'name' => $d->received_by_user_id ? optional($d->receivedBy)->name : null,
            'badge_verified' => true,
        ];
    }

    private static function proofUrl(Delivery $d): ?string
    {
        if (! $d->proof_photo_path) {
            return null;
        }

        return URL::temporarySignedRoute(
            'deliveries.proof',
            now()->addMinutes(5),
            ['delivery' => $d->id],
        );
    }
}
