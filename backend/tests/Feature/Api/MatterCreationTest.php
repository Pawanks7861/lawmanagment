<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Matter;
use App\Models\MatterEvent;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MatterCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_matter_creation_links_client_and_writes_event(): void
    {
        $chamber = Chamber::create(['name' => 'Chamber', 'slug' => 'chamber', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('advocate');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-2026-0001',
            'client_type' => 'individual',
            'name' => 'Anita Desai',
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/matters', [
            'title' => 'Desai v. Metro Builders',
            'client_id' => $client->id,
            'priority' => 'high',
            'status' => 'open',
            'assignments' => [
                ['user_id' => $user->id, 'role' => 'lead'],
            ],
            'parties' => [
                ['name' => 'Metro Builders Pvt Ltd', 'side' => 'respondent'],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.client_id', $client->id)
            ->assertJsonPath('data.client.name', 'Anita Desai');

        $matterId = $response->json('data.id');

        $this->assertDatabaseHas('matters', [
            'id' => $matterId,
            'client_id' => $client->id,
            'chamber_id' => $chamber->id,
        ]);

        $this->assertTrue(
            MatterEvent::where('matter_id', $matterId)->where('event_type', 'matter_created')->exists()
        );

        $this->getJson('/api/v1/matters/'.$matterId)
            ->assertOk()
            ->assertJsonPath('data.id', $matterId);
    }
}