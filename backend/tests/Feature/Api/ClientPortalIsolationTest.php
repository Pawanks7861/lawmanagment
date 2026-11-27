<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Matter;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientPortalIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_client_portal_user_cannot_access_other_chamber_matter(): void
    {
        $chamberA = Chamber::create(['name' => 'Chamber A', 'slug' => 'chamber-a', 'is_active' => true]);
        $chamberB = Chamber::create(['name' => 'Chamber B', 'slug' => 'chamber-b', 'is_active' => true]);

        $portalUser = User::factory()->create([
            'email' => 'client-user@example.test',
            'current_chamber_id' => $chamberA->id,
        ]);
        $portalUser->assignRole('client');
        ChamberMember::create([
            'chamber_id' => $chamberA->id,
            'user_id' => $portalUser->id,
            'status' => 'active',
        ]);

        $clientB = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'client_number' => 'CL-B-001',
            'client_type' => 'individual',
            'name' => 'Remote Client',
        ]);

        $matterB = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'matter_number' => 'MAT-B-001',
            'title' => 'Foreign Matter',
            'client_id' => $clientB->id,
            'status' => 'open',
        ]);

        app()->instance('current_chamber_id', $chamberA->id);
        Sanctum::actingAs($portalUser, ['*']);

        $this->getJson('/api/v1/matters/'.$matterB->id)->assertNotFound();
        $this->getJson('/api/v1/clients/'.$clientB->id)->assertNotFound();
    }
}