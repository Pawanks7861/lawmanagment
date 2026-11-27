<?php

namespace Tests\Feature\Auth;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SpaLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_login_with_session(): void
    {
        $chamber = Chamber::create([
            'name' => 'Test Chamber',
            'slug' => 'test-chamber',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'login@advocatesuite.test',
            'password' => 'Password@123',
            'current_chamber_id' => $chamber->id,
        ]);
        $user->assignRole('advocate');

        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $response = $this->withSession([])
            ->withHeaders([
                'Origin' => 'http://localhost:3000',
                'Referer' => 'http://localhost:3000',
            ])
            ->postJson('/api/v1/auth/login', [
                'email' => 'login@advocatesuite.test',
                'password' => 'Password@123',
            ]);

        $response->assertOk();
        $this->assertAuthenticatedAs($user);

        Sanctum::actingAs($user, ['*']);
        $me = $this->getJson('/api/v1/auth/me');
        $me->assertOk()
            ->assertJsonPath('user.email', 'login@advocatesuite.test')
            ->assertJsonPath('current_chamber.id', $chamber->id);
    }

    public function test_dashboard_counts_are_scoped_to_current_chamber(): void
    {
        $chamberA = Chamber::create(['name' => 'Chamber A', 'slug' => 'chamber-a', 'is_active' => true]);
        $chamberB = Chamber::create(['name' => 'Chamber B', 'slug' => 'chamber-b', 'is_active' => true]);

        $userA = User::factory()->create(['current_chamber_id' => $chamberA->id]);
        $userA->assignRole('advocate');
        ChamberMember::create(['chamber_id' => $chamberA->id, 'user_id' => $userA->id, 'status' => 'active']);

        Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamberA->id,
            'client_number' => 'CL-A-001',
            'name' => 'Client A',
        ]);
        Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamberB->id,
            'client_number' => 'CL-B-001',
            'name' => 'Client B',
        ]);

        app()->instance('current_chamber_id', $chamberA->id);

        Sanctum::actingAs($userA, ['*']);
        $response = $this->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.counts.clients', 1)
            ->assertJsonPath('data.chamber_id', $chamberA->id);
    }
}