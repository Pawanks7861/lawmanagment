<?php

namespace Tests\Feature\StateMachines;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HearingTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_cannot_reopen_completed_hearing(): void
    {
        $ctx = $this->boot();
        $hearing = Hearing::create([
            'chamber_id' => $ctx['chamber']->id,
            'matter_id' => $ctx['matter']->id,
            'scheduled_at' => now()->addDay(),
            'status' => 'completed',
        ]);

        Sanctum::actingAs($ctx['user'], ['*']);

        $response = $this->patchJson("/api/v1/hearings/{$hearing->id}", ['status' => 'scheduled']);

        $response->assertStatus(409)
            ->assertJsonPath('entity', 'hearing_status');
    }

    /**
     * @return array{user: User, chamber: Chamber, matter: Matter}
     */
    private function boot(): array
    {
        $user = User::factory()->create();
        $user->assignRole('chamber_owner');
        $chamber = Chamber::create(['name' => 'Hearing SM', 'slug' => 'hearing-sm', 'is_active' => true]);
        $user->update(['current_chamber_id' => $chamber->id]);
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);
        app()->instance('current_chamber_id', $chamber->id);

        $client = Client::create(['chamber_id' => $chamber->id, 'client_number' => 'CL-H', 'name' => 'C']);
        $category = MatterCategory::create(['chamber_id' => $chamber->id, 'name' => 'Cat', 'slug' => 'cat', 'is_active' => true]);
        $matter = Matter::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client->id,
            'matter_category_id' => $category->id,
            'matter_number' => 'M-H',
            'title' => 'Matter',
            'status' => 'open',
        ]);

        return ['user' => $user, 'chamber' => $chamber, 'matter' => $matter];
    }
}