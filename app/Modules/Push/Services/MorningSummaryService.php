<?php

namespace App\Modules\Push\Services;

use App\Models\User;
use App\Modules\Push\Jobs\DeliverPushMessage;
use App\Modules\Push\Models\PushDelivery;
use App\Modules\Push\Models\PushHeldItem;
use App\Modules\Push\Templates\PushTemplates;
use Illuminate\Support\Str;

/**
 * Releases quiet-hours held items into one morning summary push per user at window
 * end (Addendum B B2, push.md Section 4, checklist item 11). A user's overnight
 * items collapse into a single "You have N updates from last night" push routing to
 * the notification center; the individual in-app and email entries already exist
 * and are unchanged. Runs from the scheduled push:morning-summary command (07:00
 * Africa/Lagos) and only releases a user whose quiet window has actually ended, so
 * a re-run inside the window is a safe no-op.
 */
class MorningSummaryService
{
    public function __construct(private readonly QuietHours $quietHours) {}

    /** @return int number of users summarized */
    public function run(): int
    {
        $userIds = PushHeldItem::whereNull('released_at')
            ->distinct()
            ->pluck('user_id');

        $summarized = 0;

        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if (! $user) {
                continue;
            }

            // Only release once the user's quiet window has ended.
            if ($this->quietHours->isWithin(PushPreferences::for($user)->quietHours())) {
                continue;
            }

            $summarized += $this->summarize($user) ? 1 : 0;
        }

        return $summarized;
    }

    private function summarize(User $user): bool
    {
        $items = PushHeldItem::where('user_id', $user->id)->whereNull('released_at')->get();

        if ($items->isEmpty()) {
            return false;
        }

        $summaryRef = (string) Str::uuid();
        $estateId = $items->pluck('estate_id')->filter()->first();

        $message = PushTemplates::morningSummary($items->count(), $estateId)
            ->notificationId($summaryRef);

        // Deliver the single summary push (bypasses quiet hours: the window ended).
        DeliverPushMessage::dispatch($user->id, $message);

        // Marker row for the HQ panel; the per-device 'sent' rows are logged by the job.
        PushDelivery::create([
            'estate_id' => $estateId,
            'user_id' => $user->id,
            'notification_id' => $summaryRef,
            'category' => $message->category->value,
            'collapse_key' => $message->getCollapseKey(),
            'status' => PushDelivery::STATUS_SUMMARY,
            'title' => $message->getTitle(),
            'body' => $message->getBody(),
            'route' => $message->getRoute(),
        ]);

        PushHeldItem::where('user_id', $user->id)
            ->whereNull('released_at')
            ->update(['released_at' => now(), 'summary_ref' => $summaryRef]);

        event('push.morning_summary_sent', ['user_id' => $user->id, 'count' => $items->count()]);

        return true;
    }
}
