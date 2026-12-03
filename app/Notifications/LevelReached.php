<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class LevelReached extends Notification
{
    public function __construct(private readonly int $level) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'level', 'level' => $this->level];
    }
}
