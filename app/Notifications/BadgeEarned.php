<?php

namespace App\Notifications;

use App\Models\Badge;
use Illuminate\Notifications\Notification;

class BadgeEarned extends Notification
{
    public function __construct(private readonly Badge $badge) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** Raw translations are stored, so the message follows the reader's language. */
    public function toArray(object $notifiable): array
    {
        return ['kind' => 'badge', 'slug' => $this->badge->slug, 'name' => $this->badge->name, 'icon' => $this->badge->icon];
    }
}
