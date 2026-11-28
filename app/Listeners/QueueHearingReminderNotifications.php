<?php

namespace App\Listeners;

use App\Jobs\SendUpcomingHearingReminders;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Dispatches reminder sweep jobs (used by artisan / schedule and optional event hooks).
 */
class QueueHearingReminderNotifications implements ShouldQueue
{
    public function handle(?string $window = null): void
    {
        SendUpcomingHearingReminders::dispatch($window ?: 'day_before');
    }
}
