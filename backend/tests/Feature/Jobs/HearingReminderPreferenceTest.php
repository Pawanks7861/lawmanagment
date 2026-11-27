<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SendUpcomingHearingReminders;
use App\Models\Chamber;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\Matter;
use App\Models\User;
use App\Notifications\UpcomingHearingReminder;
use App\Services\HearingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HearingReminderPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_opted_out_user_receives_no_channels(): void
    {
        Notification::fake();

        [$advocate, $hearing] = $this->seedTomorrowHearing([
            'hearing_reminders' => false,
        ]);

        (new SendUpcomingHearingReminders('day_before'))->handle();

        Notification::assertNothingSent();
        $this->assertNotNull($hearing->id);
        $this->assertNotNull($advocate->id);
    }

    public function test_reschedule_invalidates_previous_dedupe_key(): void
    {
        Notification::fake();

        [$advocate, $hearing] = $this->seedTomorrowHearing();
        $oldTs = $hearing->scheduled_at->timestamp;

        (new SendUpcomingHearingReminders('day_before'))->handle();
        Notification::assertSentToTimes($advocate, UpcomingHearingReminder::class, 1);

        $newAt = now(config('app.timezone'))->addDay()->setTime(15, 30);
        app(HearingService::class)->update($hearing, [
            'scheduled_at' => $newAt->toIso8601String(),
        ], $advocate->id);

        $this->assertFalse(
            Cache::has(sprintf('hearing-reminder:tomorrow:%d:%s:%s', $hearing->id, $advocate->id, $oldTs))
        );

        (new SendUpcomingHearingReminders('day_before'))->handle();
        Notification::assertSentToTimes($advocate, UpcomingHearingReminder::class, 2);
    }

    /**
     * @param  array<string, mixed>  $prefs
     * @return array{0: User, 1: Hearing}
     */
    private function seedTomorrowHearing(array $prefs = []): array
    {
        $chamber = Chamber::create(['name' => 'Pref', 'slug' => 'pref-'.uniqid(), 'is_active' => true]);
        $advocate = User::factory()->create([
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
            'notification_preferences' => array_merge(['hearing_reminders' => true], $prefs),
        ]);
        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-PREF',
            'client_type' => 'individual',
            'name' => 'Pref Client',
            'onboarding_status' => 'active',
        ]);
        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-PREF',
            'title' => 'Pref matter',
            'client_id' => $client->id,
            'status' => 'open',
        ]);
        $hearing = Hearing::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matter->id,
            'title' => 'Arguments',
            'status' => 'scheduled',
            'scheduled_at' => now(config('app.timezone'))->addDay()->setTime(11, 0),
            'assigned_advocate_id' => $advocate->id,
        ]);

        return [$advocate, $hearing];
    }
}
