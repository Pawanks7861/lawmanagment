<?php

use App\Jobs\DispatchScheduledCourtSyncs;
use App\Jobs\SendUpcomingHearingReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('hearings:send-reminders {window=day_before}', function (string $window) {
    SendUpcomingHearingReminders::dispatchSync($window);
    $this->info("Hearing reminders dispatched for window [{$window}].");
})->purpose('Send upcoming hearing reminder notifications');

Schedule::job(new SendUpcomingHearingReminders('day_before'))
    ->dailyAt('09:00')
    ->timezone(config('app.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->name('hearing-reminders-tomorrow');

Schedule::job(new SendUpcomingHearingReminders('today'))
    ->dailyAt('07:30')
    ->timezone(config('app.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->name('hearing-reminders-today');

Schedule::job(new SendUpcomingHearingReminders('preparation'))
    ->dailyAt('10:00')
    ->timezone(config('app.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->name('hearing-reminders-preparation');

// Only dispatches jobs for connections with auto_sync_enabled + connected status.
Schedule::job(new DispatchScheduledCourtSyncs)
    ->hourly()
    ->timezone(config('app.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->name('court-sync-dispatcher');

// Encrypted DB dump + private file archive (requires mysqldump / ZipArchive on host).
Schedule::command('backup:database --encrypt --keep=14')
    ->dailyAt('01:15')
    ->timezone(config('app.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->name('backup-database')
    ->environments(['production', 'staging']);

Schedule::command('backup:files --keep=14')
    ->dailyAt('01:45')
    ->timezone(config('app.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->name('backup-files')
    ->environments(['production', 'staging']);
