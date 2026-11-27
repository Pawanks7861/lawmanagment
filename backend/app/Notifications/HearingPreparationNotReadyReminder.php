<?php

namespace App\Notifications;

use App\Models\Hearing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class HearingPreparationNotReadyReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Hearing $hearing) {}

    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'wantsHearingReminders') && ! $notifiable->wantsHearingReminders()) {
            return [];
        }

        return ['app_database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'hearing_preparation_not_ready',
            'hearing_id' => $this->hearing->id,
            'matter_id' => $this->hearing->matter_id,
            'scheduled_at' => $this->hearing->scheduled_at?->toIso8601String(),
            'title' => 'Hearing tomorrow — preparation not ready',
            'message' => 'Required preparation is not confirmed Ready for the hearing on '
                .$this->hearing->scheduled_at?->format('d M Y').'. Review the preparation checklist.',
            'action' => 'Open preparation',
        ];
    }
}
