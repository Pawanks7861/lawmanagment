<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\HearingHistory;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HearingOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function bootChamber(User $user): Chamber
    {
        $chamber = Chamber::create(['name' => 'Hearing Chamber', 'slug' => 'hearing-chamber', 'is_active' => true]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        return $chamber;
    }

    protected function seedMatter(Chamber $chamber, User $user): Matter
    {
        $client = Client::create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-TEST-001',
            'name' => 'Test Client',
        ]);
        $category = MatterCategory::create([
            'chamber_id' => $chamber->id,
            'name' => 'Civil',
            'slug' => 'civil',
            'is_active' => true,
        ]);

        return Matter::create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-TEST-001',
            'title' => 'Test matter',
            'client_id' => $client->id,
            'category_id' => $category->id,
            'assigned_advocate_id' => $user->id,
            'status' => 'open',
        ]);
    }

    public function test_hearing_schedule_and_reschedule_preserves_history(): void
    {
        $user = User::factory()->create();
        $user->assignRole('chamber_owner');
        $chamber = $this->bootChamber($user);
        $matter = $this->seedMatter($chamber, $user);

        Sanctum::actingAs($user, ['*']);

        $create = $this->postJson('/api/v1/hearings', [
            'matter_id' => $matter->id,
            'hearing_date' => '2026-12-01',
            'hearing_time' => '10:30',
            'hearing_type' => 'regular',
            'assigned_advocate_id' => $user->id,
        ])->assertCreated();

        $hearingId = $create->json('data.id');

        $this->patchJson('/api/v1/hearings/'.$hearingId, [
            'matter_id' => $matter->id,
            'hearing_date' => '2026-12-05',
            'hearing_time' => '11:00',
        ])->assertOk();

        $histories = HearingHistory::where('hearing_id', $hearingId)->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(2, $histories->count());
        $this->assertTrue($histories->contains(fn ($row) => $row->event_type === 'created'));
        $this->assertTrue($histories->contains(fn ($row) => $row->event_type === 'rescheduled'));
    }

    public function test_chamber_isolation_on_hearings(): void
    {
        $userA = User::factory()->create();
        $userA->assignRole('advocate');
        $chamberA = $this->bootChamber($userA);

        $chamberB = Chamber::create(['name' => 'Chamber B', 'slug' => 'chamber-b', 'is_active' => true]);
        $otherMatter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'matter_number' => 'MAT-B-001',
            'title' => 'Other chamber matter',
            'client_id' => Client::withoutGlobalScopes()->create([
                'chamber_id' => $chamberB->id,
                'client_number' => 'CL-B-001',
                'name' => 'B Client',
            ])->id,
            'status' => 'open',
        ]);

        $foreign = Hearing::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'matter_id' => $otherMatter->id,
            'scheduled_at' => now()->addDay(),
            'status' => 'scheduled',
        ]);

        Sanctum::actingAs($userA, ['*']);

        $this->getJson('/api/v1/hearings')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/hearings/'.$foreign->id)->assertNotFound();
    }
}