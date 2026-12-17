<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notify(User $recipient, string $type, string $title, string $message, ?string $actionUrl = null): UserNotification
    {
        return UserNotification::create([
            'user_id' => $recipient->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
        ]);
    }

    /**
     * @param  iterable<int, User>|Collection<int, User>  $recipients
     */
    public function notifyMany(iterable $recipients, string $type, string $title, string $message, ?string $actionUrl = null): void
    {
        $seen = [];

        foreach ($recipients as $recipient) {
            if (! $recipient instanceof User || isset($seen[$recipient->id])) {
                continue;
            }

            $seen[$recipient->id] = true;
            $this->notify($recipient, $type, $title, $message, $actionUrl);
        }
    }
}
