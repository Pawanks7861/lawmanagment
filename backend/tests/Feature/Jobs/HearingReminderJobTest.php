<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SendUpcomingHearingReminders;
use App\Models\Chamber;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\Matter;
use App\Models\User;
use App\Notifications\UpcomingHearingReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HearingReminderJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_reminder_for_tomorrow_hearing_once(): void
    {
        Notification::fake();

        $chamber = Chamber::create(['name' => 'Remind', 'slug' => 'remind-'.uniqid(), 'is_active' => true]);
        $advocate = User::factory()->create(['current_chamber_id' => $chamber->id, 'status' => 'active']);
        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-R-1',
            'client_type' => 'individual',
            'name' => 'Reminder Client',
            'onboarding_status' => 'active',
        ]);
        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-R-1',
            'title' => 'Reminder matter',
            'client_id' => $client->id,
            'status' => 'open',
        ]);

        Hearing::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Arguments',
            'status' => 'scheduled',
            'scheduled_at' => now(config('app.timezone'))->addDay()->setTime(11, 0),
            'assigned_advocate_id' => $advocate->id,
        ]);

        (new SendUpcomingHearingReminders('day_before'))->handle();
        (new SendUpcomingHearingReminders('day_before'))->handle();

        Notification::assertSentToTimes($advocate, UpcomingHearingReminder::class, 1);
    }
}
