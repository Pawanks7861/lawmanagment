<?php

namespace App\Notifications;

use App\Models\Hearing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UpcomingHearingReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Hearing $hearing) {}

    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'wantsHearingReminders') && ! $notifiable->wantsHearingReminders()) {
            return [];
        }

        $channels = ['app_database'];

        // Email only when SMTP is configured and the user opted in.
        $prefs = is_object($notifiable) && isset($notifiable->notification_preferences)
            ? ($notifiable->notification_preferences ?? [])
            : [];
        $mailConfigured = filled(config('mail.mailers.smtp.host'))
            && config('mail.default') !== 'log'
            && config('mail.default') !== 'array';

        if (($prefs['hearing_reminders_email'] ?? false) && $mailConfigured && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'upcoming_hearing_reminder',
            'hearing_id' => $this->hearing->id,
            'matter_id' => $this->hearing->matter_id,
            'scheduled_at' => $this->hearing->scheduled_at?->toIso8601String(),
            'title' => 'Upcoming hearing',
            'message' => 'Hearing scheduled at '.$this->hearing->scheduled_at?->format('d M Y, H:i'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Upcoming hearing reminder')
            ->line('You have an upcoming hearing at '.$this->hearing->scheduled_at?->format('d M Y, H:i').'.')
            ->line('This message was sent because hearing email reminders are enabled for your account.');
    }
}