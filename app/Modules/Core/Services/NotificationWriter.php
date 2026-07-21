<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\Notification;
use App\Modules\Core\Models\NotificationPreference;
use Illuminate\Support\Facades\Mail;

/**
 * The shared in-app notification stack (core.md 3.10). Other modules write
 * through this. Honors the user's channel preferences; email delivery is best
 * effort through the array/log mailer until real transport is wired.
 */
class NotificationWriter
{
    public function push(
        User|int $user,
        string $category,
        string $title,
        ?string $body = null,
        ?string $deepLink = null,
        ?int $estateId = null,
        bool $email = false,
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        $notification = Notification::create([
            'user_id' => $userId,
            'estate_id' => $estateId,
            'category' => $category,
            'title' => $title,
            'body' => $body,
            'deep_link' => $deepLink,
            'created_at' => now(),
        ]);

        if ($email && $this->emailEnabled($userId, $category)) {
            $address = ($user instanceof User ? $user : User::find($userId))?->email;
            if ($address) {
                Mail::raw($title.($body ? "\n\n".$body : ''), function ($message) use ($address, $title) {
                    $message->to($address)->subject($title);
                });
            }
        }

        return $notification;
    }

    private function emailEnabled(int $userId, string $category): bool
    {
        $pref = NotificationPreference::where('user_id', $userId)->whereNull('estate_id')->first();
        $categories = $pref?->categories ?? NotificationPreference::defaults()['categories'];

        return (bool) ($categories[$category]['email'] ?? true);
    }
}
