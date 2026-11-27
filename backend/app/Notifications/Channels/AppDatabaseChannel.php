<?php

namespace App\Notifications\Channels;

use App\Models\AppNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class AppDatabaseChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $data = $notification->toDatabase($notifiable);
        $chamberId = $data['chamber_id'] ?? $notifiable->current_chamber_id ?? app('current_chamber_id');

        AppNotification::create([
            'id' => (string) Str::uuid(),
            'type' => get_class($notification),
            'notifiable_type' => $notifiable::class,
            'notifiable_id' => $notifiable->getKey(),
            'chamber_id' => $chamberId,
            'data' => $data,
            'read_at' => null,
        ]);
    }
}