<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientChamberIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_chamber_a_cannot_list_or_view_chamber_b_clients(): void
    {
        $chamberA = Chamber::create(['name' => 'Chamber A', 'slug' => 'chamber-a', 'is_active' => true]);
        $chamberB = Chamber::create(['name' => 'Chamber B', 'slug' => 'chamber-b', 'is_active' => true]);

        $userA = User::factory()->create(['current_chamber_id' => $chamberA->id]);
        $userA->assignRole('advocate');
        ChamberMember::create(['chamber_id' => $chamberA->id, 'user_id' => $userA->id, 'status' => 'active']);

        $clientB = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'client_number' => 'CL-2026-0001',
            'name' => 'Other Chamber Client',
        ]);

        Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamberA->id,
            'client_number' => 'CL-2026-0002',
            'name' => 'Chamber A Client',
        ]);

        app()->instance('current_chamber_id', $chamberA->id);
        Sanctum::actingAs($userA, ['*']);

        $this->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/clients/'.$clientB->id)
            ->assertNotFound();
    }

    public function test_client_crud_in_own_chamber(): void
    {
        $chamber = Chamber::create(['name' => 'Chamber', 'slug' => 'chamber', 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id]);
        $user->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $chamber->id, 'user_id' => $user->id, 'status' => 'active']);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $create = $this->postJson('/api/v1/clients', [
            'client_type' => 'individual',
            'name' => 'Ramesh Iyer',
            'mobile' => '9876543210',
            'email' => 'ramesh@example.test',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.name', 'Ramesh Iyer')
            ->assertJsonStructure(['data' => ['client_number'], 'meta' => ['duplicate_check']]);

        $clientId = $create->json('data.id');

        $this->patchJson('/api/v1/clients/'.$clientId, ['city' => 'Coimbatore'])
            ->assertOk()
            ->assertJsonPath('data.city', 'Coimbatore');

        $this->postJson('/api/v1/clients/'.$clientId.'/archive')
            ->assertOk()
            ->assertJsonPath('meta.archived', true);
    }
}