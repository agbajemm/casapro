<?php

namespace App\Modules\Deliveries\Services;

use App\Models\User;
use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Push\Messages\PushMessage;
use App\Modules\Push\Services\PushDispatcher;
use App\Modules\Push\Templates\PushTemplates;

/**
 * Rides the shared notification stack for delivery lifecycle notices (deliveries.md
 * 4, C4). Each notice writes the in-app row through B1's NotificationWriter (category
 * access) and the push rail through B9's PushDispatcher using B9's central delivery
 * templates (deliveryArrived / deliveryInCustody / deliveryCollected). Redaction is
 * enforced centrally in PushTemplates: names and labels only, never courier phones
 * or codes. A perishable/food arrival joins the urgent set and bypasses quiet hours;
 * ordinary delivery notices respect quiet hours (the template + dispatcher decide).
 */
class DeliveryNotifier
{
    public function __construct(
        private NotificationWriter $notifications,
        private PushDispatcher $push,
    ) {}

    public function arrived(Delivery $delivery): void
    {
        $courier = $delivery->vendor ?: ($delivery->courier_name ?: 'a courier');
        $this->fanOut(
            $delivery,
            title: 'Delivery at the gate',
            body: 'A delivery from '.$courier.' for your unit is at the gate.',
            deepLink: '/access/deliveries/'.$delivery->id,
            push: fn (?int $estateId) => PushTemplates::deliveryArrived($courier, $delivery->id, (bool) $delivery->perishable, $estateId),
        );
    }

    public function inCustody(Delivery $delivery): void
    {
        $where = $delivery->custody_location ?: 'the gate house';
        $this->fanOut(
            $delivery,
            title: 'Delivery held for you',
            body: 'Your delivery is waiting at '.$where.'.',
            deepLink: '/access/deliveries/'.$delivery->id,
            push: fn (?int $estateId) => PushTemplates::deliveryInCustody($where, $delivery->id, $estateId),
        );
    }

    public function collected(Delivery $delivery): void
    {
        $this->fanOut(
            $delivery,
            title: 'Delivery collected',
            body: 'Your delivery has been collected. Tap for the details.',
            deepLink: '/access/deliveries/'.$delivery->id,
            push: fn (?int $estateId) => PushTemplates::deliveryCollected($delivery->id, $estateId),
        );
    }

    /**
     * @param  callable(?int):PushMessage  $push
     */
    private function fanOut(Delivery $delivery, string $title, string $body, string $deepLink, callable $push): void
    {
        foreach ($this->recipients($delivery) as $user) {
            $this->notifications->push(
                user: $user,
                category: 'access',
                title: $title,
                body: $body,
                deepLink: $deepLink,
                estateId: $delivery->estate_id,
            );

            try {
                $this->push->dispatch($user, $push($delivery->estate_id));
            } catch (\Throwable) {
                // Push is best-effort; the in-app row is the source of truth.
            }
        }
    }

    /**
     * Active residents of the delivery's unit (the people who approve/collect). The
     * raiser of an expected delivery is always included.
     *
     * @return array<int,User>
     */
    private function recipients(Delivery $delivery): array
    {
        $userIds = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $delivery->estate_id)
            ->where('unit_id', $delivery->unit_id)
            ->where('status', 'active')
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->all();

        if ($delivery->expected_by_user_id) {
            $userIds[] = $delivery->expected_by_user_id;
        }

        $userIds = array_values(array_unique(array_filter($userIds)));

        return $userIds ? User::whereIn('id', $userIds)->get()->all() : [];
    }
}
