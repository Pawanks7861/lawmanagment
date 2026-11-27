<?php

namespace Tests\Feature\Api;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Court;
use App\Models\CourtCase;
use App\Models\Matter;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourtCaseModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_list_create_and_link_court_case_to_matter(): void
    {
        $chamber = Chamber::create(['name' => 'CC Chamber', 'slug' => 'cc-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['current_chamber_id' => $chamber->id, 'status' => 'active']);
        $user->assignRole('chamber_owner');
        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'is_owner' => true,
            'status' => 'active',
        ]);

        $client = Client::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'client_number' => 'CL-CC-1',
            'client_type' => 'individual',
            'name' => 'Litigant Client',
            'onboarding_status' => 'active',
        ]);

        $matter = Matter::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'matter_number' => 'MAT-CC-1',
            'title' => 'Property Dispute',
            'client_id' => $client->id,
            'assigned_advocate_id' => $user->id,
            'status' => 'open',
        ]);

        $court = Court::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'name' => 'City Civil Court',
            'court_type' => 'district',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        app()->instance('current_chamber_id', $chamber->id);
        Sanctum::actingAs($user, ['*']);

        $create = $this->postJson('/api/v1/court-cases', [
            'matter_id' => $matter->id,
            'court_id' => $court->id,
            'case_number' => 'SC-100/2026',
            'title' => 'Original Suit',
            'case_type' => 'Civil',
            'status' => 'active',
            'filing_date' => '2026-01-15',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.case_number', 'SC-100/2026')
            ->assertJsonPath('data.matter.matter_number', 'MAT-CC-1');

        $this->getJson('/api/v1/court-cases?search=SC-100&client_id='.$client->id)
            ->assertOk()
            ->assertJsonPath('data.0.case_number', 'SC-100/2026');

        $id = $create->json('data.id');

        $this->putJson('/api/v1/court-cases/'.$id, [
            'status' => 'stayed',
            'title' => 'Original Suit — stayed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'stayed');

        $this->assertDatabaseHas('court_cases', [
            'id' => $id,
            'matter_id' => $matter->id,
            'status' => 'stayed',
        ]);
    }

    public function test_chamber_isolation_on_court_cases(): void
    {
        $a = Chamber::create(['name' => 'A', 'slug' => 'a-'.uniqid(), 'is_active' => true]);
        $b = Chamber::create(['name' => 'B', 'slug' => 'b-'.uniqid(), 'is_active' => true]);

        $userA = User::factory()->create(['current_chamber_id' => $a->id, 'status' => 'active']);
        $userA->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $a->id, 'user_id' => $userA->id, 'is_owner' => true, 'status' => 'active']);

        $userB = User::factory()->create(['current_chamber_id' => $b->id, 'status' => 'active']);
        $userB->assignRole('chamber_owner');
        ChamberMember::create(['chamber_id' => $b->id, 'user_id' => $userB->id, 'is_owner' => true, 'status' => 'active']);

        $case = CourtCase::withoutGlobalScopes()->create([
            'chamber_id' => $a->id,
            'case_number' => 'SECRET-1',
            'status' => 'active',
        ]);

        Sanctum::actingAs($userB, ['*']);
        app()->instance('current_chamber_id', $b->id);

        $this->getJson('/api/v1/court-cases/'.$case->id)->assertNotFound();
    }
}
