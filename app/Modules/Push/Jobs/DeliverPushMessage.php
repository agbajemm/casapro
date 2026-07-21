<?php

namespace App\Modules\Push\Jobs;

use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Messages\PushMessage;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Services\TokenPruner;
use App\Modules\Push\Support\PushEnvelope;
use App\Support\Drivers\PushDriver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * The queued FCM delivery for one push to one user's devices (queue all sends).
 * Fans out to every registered device, records each attempt to push_deliveries,
 * and prunes any token the provider rejects as invalid (checklist items 6, 8, 9).
 * The data payload is built from the central envelope so the app routes it exactly
 * like the matching email deep link.
 */
class DeliverPushMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $userId,
        public readonly PushMessage $message,
    ) {}

    public function handle(PushDriver $driver, TokenPruner $pruner): void
    {
        $devices = UserDevice::where('user_id', $this->userId)->get();

        if ($devices->isEmpty()) {
            return;
        }

        $envelope = new PushEnvelope($this->message);
        $payload = $envelope->toArray();
        $title = $this->message->getTitle();
        $body = $this->message->getBody();

        foreach ($devices as $device) {
            $accepted = $driver->send($device->fcm_token, $title, $body, $payload);

            if (! $accepted) {
                // Provider rejected the token as unregistered/invalid: prune it.
                $pruner->prune(
                    $device,
                    $this->message->category->value,
                    $this->message->getNotificationId(),
                    $this->message->getCollapseKey(),
                );

                continue;
            }

            PushDelivery::create([
                'estate_id' => $this->message->getEstateId(),
                'user_id' => $this->userId,
                'user_device_id' => $device->id,
                'notification_id' => $this->message->getNotificationId(),
                'category' => $this->message->category->value,
                'collapse_key' => $this->message->getCollapseKey(),
                'status' => PushDelivery::STATUS_SENT,
                'title' => $title,
                'body' => $body,
                'route' => $this->message->getRoute(),
                'ttl' => $this->message->effectiveTtl(),
            ]);
        }
    }
}
